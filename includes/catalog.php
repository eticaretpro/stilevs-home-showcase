<?php
/**
 * Ürün kataloğu: XML kaynaklarını okur, önbelleğe alır, filtreler.
 */
defined('GRANITE') || exit;

const CATALOG_VERSION = 4;

function catalog_cache_file(): string
{
    return STORAGE . '/cache/catalog.php';
}

/** Ayarlar değişince önbelleğin yeniden kurulmasını sağlayan imza */
function catalog_signature(): string
{
    return md5(serialize([cfg('feeds', []), (bool) cfg('show_inactive', true)]));
}

/**
 * Kataloğu döndürür: ['built', 'ok', 'products', 'tree', 'brands'].
 * Süresi dolduysa kaynaklardan yeniler; kaynak yanıt vermezse eldeki veriyi kullanır.
 */
function catalog(): array
{
    static $catalog = null;
    if ($catalog !== null) {
        return $catalog;
    }

    $file = catalog_cache_file();
    $data = is_file($file) ? @include $file : null;
    $valid = is_array($data)
        && ($data['v'] ?? 0) === CATALOG_VERSION
        && ($data['sig'] ?? '') === catalog_signature();
    if (!$valid) {
        $data = null;
    }

    $fresh = $data !== null && (filemtime($file) + (int) cfg('cache_ttl', 21600)) > time();
    if (!$fresh) {
        $rebuilt = catalog_rebuild($data);
        if ($rebuilt !== null) {
            $data = $rebuilt;
        }
    }

    return $catalog = $data ?: ['v' => CATALOG_VERSION, 'built' => 0, 'ok' => false, 'products' => [], 'tree' => [], 'brands' => []];
}

/**
 * Kaynakları indirip önbelleği yeniden kurar.
 * $old: eldeki (süresi dolmuş) katalog; bir kaynak yanıt vermezse o kaynağın eski ürünleri korunur.
 */
function catalog_rebuild(?array $old, bool $force = false): ?array
{
    $file = catalog_cache_file();
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    // Aynı anda yalnızca bir istek yenileme yapsın.
    $lock = @fopen($dir . '/.lock', 'c');
    if ($lock) {
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            if ($old !== null && !$force) {
                fclose($lock);
                return null;
            }
            flock($lock, LOCK_EX);
            clearstatcache(true, $file);
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
            $other = is_file($file) ? @include $file : null;
            if (!$force && is_array($other) && ($other['sig'] ?? '') === catalog_signature() && ($other['v'] ?? 0) === CATALOG_VERSION) {
                flock($lock, LOCK_UN);
                fclose($lock);
                return $other;
            }
        }
    }

    $products = [];
    $allOk = true;
    foreach ((array) cfg('feeds', []) as $feed) {
        $key = slugify((string) ($feed['key'] ?? ''));
        $feedUrl = (string) ($feed['url'] ?? '');
        if ($key === '' || $feedUrl === '') {
            continue;
        }
        $raw = http_get($feedUrl);
        $items = $raw !== null ? parse_feed($raw, $key, (string) ($feed['brand'] ?? '')) : null;

        if ($items === null) {
            $allOk = false;
            // Önce eldeki eski ürünler, yoksa projeyle gelen yedek dosya.
            if ($old !== null) {
                $items = array_filter($old['products'], function ($p) use ($key) {
                    return $p['feed'] === $key;
                });
            }
            if (!$items) {
                $seed = STORAGE . '/seed/' . $key . '.xml';
                $items = is_file($seed) ? parse_feed((string) file_get_contents($seed), $key, (string) ($feed['brand'] ?? '')) : null;
            }
        }
        foreach ((array) $items as $id => $product) {
            $products[$id] = $product;
        }
    }

    if (!cfg('show_inactive', true)) {
        $products = array_filter($products, function ($p) {
            return $p['active'];
        });
    }

    // Varsayılan sıra: satışta olanlar, görseli olanlar, en yeni ürünler önce.
    uasort($products, function ($a, $b) {
        return [$b['active'], !empty($b['images']), $b['num']] <=> [$a['active'], !empty($a['images']), $a['num']];
    });

    $data = [
        'v'        => CATALOG_VERSION,
        'sig'      => catalog_signature(),
        'built'    => time(),
        'ok'       => $allOk,
        'products' => $products,
        'tree'     => build_category_tree($products),
        'brands'   => build_brands($products),
    ];

    if ($products) {
        $tmp = $file . '.' . getmypid() . '.tmp';
        $written = @file_put_contents($tmp, "<?php\nreturn " . var_export($data, true) . ";\n", LOCK_EX);
        if ($written !== false && @rename($tmp, $file)) {
            if (!$allOk) {
                // Kaynak yanıt vermedi: 10 dakika sonra yeniden dene.
                @touch($file, time() - (int) cfg('cache_ttl', 21600) + 600);
            }
            clearstatcache(true, $file);
            if (function_exists('opcache_invalidate')) {
                @opcache_invalidate($file, true);
            }
        } else {
            @unlink($tmp);
        }
    }

    if ($lock) {
        flock($lock, LOCK_UN);
        fclose($lock);
    }
    return $products ? $data : null;
}

/** Bir adresi indirir; başarısızsa null döner */
function http_get(string $address, int $timeout = 12): ?string
{
    if (function_exists('curl_init')) {
        $ch = curl_init($address);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 3,
            CURLOPT_CONNECTTIMEOUT => 6,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_ENCODING       => '',
            CURLOPT_USERAGENT      => 'GraniteCatalog/1.0',
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if (PHP_VERSION_ID < 80000) {
            curl_close($ch);
        }
        return ($body !== false && $status >= 200 && $status < 300 && $body !== '') ? (string) $body : null;
    }
    $context = stream_context_create(['http' => ['timeout' => $timeout, 'user_agent' => 'GraniteCatalog/1.0']]);
    $body = @file_get_contents($address, false, $context);
    return ($body !== false && $body !== '') ? $body : null;
}

/** XML metnini ürün dizisine çevirir; geçersizse null döner */
function parse_feed(string $raw, string $feedKey, string $brandOverride = ''): ?array
{
    if (!function_exists('simplexml_load_string')) {
        return null;
    }
    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($raw, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
    libxml_clear_errors();
    if ($xml === false || !isset($xml->product)) {
        return null;
    }

    $products = [];
    foreach ($xml->product as $node) {
        $sourceId = trim((string) $node->id);
        if ($sourceId === '') {
            continue;
        }
        $name = trim((string) $node->description) !== '' ? trim((string) $node->description) : trim((string) $node->name);
        if ($name === '') {
            continue;
        }

        $images = [];
        foreach ($node->children() as $tag => $value) {
            $value = trim((string) $value);
            if (strpos($tag, 'image') === 0 && preg_match('#^https?://#i', $value)) {
                $images[] = $value;
            }
        }

        $cats = [];
        foreach ([(string) $node->main_category, (string) $node->top_category, (string) $node->sub_category] as $cat) {
            $cat = trim($cat);
            if ($cat !== '') {
                $cats[] = $cat;
            }
        }
        if (!$cats) {
            $parts = array_filter(array_map('trim', explode('>>>', (string) $node->category)));
            $cats = $parts ? array_values($parts) : ['Diğer'];
        }
        $paths = [];
        $path = '';
        foreach ($cats as $cat) {
            $path = ltrim($path . '/' . slugify($cat), '/');
            $paths[] = $path;
        }

        $attrs = [];
        if (isset($node->attributes->attribute)) {
            foreach ($node->attributes->attribute as $attr) {
                $attrName = trim((string) $attr->name);
                $attrValue = trim((string) $attr->value);
                if ($attrName !== '' && $attrValue !== '' && !in_array($attrValue, $attrs[$attrName] ?? [], true)) {
                    $attrs[$attrName][] = $attrValue;
                }
            }
        }

        $brand = $brandOverride !== '' ? $brandOverride : trim((string) $node->brand);
        $detail = sanitize_html((string) $node->detail);
        $plain = html_entity_decode(strip_tags(str_replace(['<br>', '</p>', '</li>'], ' ', $detail)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $price = (float) $node->price;
        $listPrice = (float) $node->listPrice;
        $link = trim((string) $node->link);
        $code = trim((string) $node->productCode);
        $barcode = trim((string) $node->barcode);
        $id = $feedKey . '-' . preg_replace('/[^A-Za-z0-9_]/', '', $sourceId);

        $products[$id] = [
            'id'         => $id,
            'num'        => (int) $sourceId,
            'feed'       => $feedKey,
            'code'       => $code,
            'barcode'    => $barcode,
            'brand'      => $brand,
            'brand_slug' => slugify($brand),
            'name'       => $name,
            'cats'       => $cats,
            'paths'      => $paths,
            'active'     => trim((string) $node->active) === '1',
            'featured'   => trim((string) $node->show_home) === '1',
            'images'     => $images,
            'price'      => $price,
            'list_price' => $listPrice,
            'currency'   => trim((string) $node->currency) ?: 'TRY',
            'link'       => preg_match('#^https?://#i', $link) ? $link : '',
            'detail'     => $detail,
            'summary'    => excerpt($plain, 180),
            'attrs'      => $attrs,
            'search'     => ' ' . slugify($name . ' ' . $brand . ' ' . $code . ' ' . $barcode . ' ' . implode(' ', $cats)) . ' ',
        ];
    }
    // Markası boş gelen ürünlere, bu kaynağın en sık geçen markası yazılır.
    $counts = array_count_values(array_filter(array_column($products, 'brand'), 'strlen'));
    if ($counts) {
        arsort($counts);
        $fallback = (string) key($counts);
        foreach ($products as &$product) {
            if ($product['brand'] === '') {
                $product['brand'] = $fallback;
                $product['brand_slug'] = slugify($fallback);
                $product['search'] .= slugify($fallback) . ' ';
            }
        }
        unset($product);
    }
    return $products ?: null;
}

/** Ürün açıklamasındaki HTML'i güvenli, sade etiketlere indirger */
function sanitize_html(string $html): string
{
    $html = preg_replace('#<(script|style|iframe|object|embed)\b.*?</\1>#is', '', $html);
    $html = preg_replace('#<(/?)div\b[^>]*>#i', '<$1p>', (string) $html);
    $html = strip_tags((string) $html, '<p><br><ul><ol><li><strong><b><em><i><u><h3><h4><h5><table><thead><tbody><tr><td><th>');
    $html = preg_replace('#<([a-z0-9]+)\b[^>]*>#i', '<$1>', $html);   // tüm nitelikleri kaldır
    $html = preg_replace('#<p>\s*<p>#i', '<p>', (string) $html);
    $html = preg_replace('#</p>\s*</p>#i', '</p>', (string) $html);
    $html = preg_replace('#<p>(\s|&nbsp;|<br>)*</p>#i', '', (string) $html);
    return trim((string) $html);
}

/** Ürünlerden üç seviyeli kategori ağacı kurar */
function build_category_tree(array $products): array
{
    $tree = [];
    foreach ($products as $product) {
        $level = &$tree;
        foreach ($product['cats'] as $i => $cat) {
            $path = $product['paths'][$i];
            if (!isset($level[$path])) {
                $level[$path] = ['name' => $cat, 'path' => $path, 'count' => 0, 'children' => []];
            }
            $level[$path]['count']++;
            $level = &$level[$path]['children'];
        }
        unset($level);
    }
    sort_category_level($tree);
    return $tree;
}

function sort_category_level(array &$level): void
{
    uasort($level, function ($a, $b) {
        return [$a['path'] === 'diger', $b['count'], $a['path']] <=> [$b['path'] === 'diger', $a['count'], $b['path']];
    });
    foreach ($level as &$node) {
        if ($node['children']) {
            sort_category_level($node['children']);
        }
    }
}

function build_brands(array $products): array
{
    $brands = [];
    foreach ($products as $product) {
        if ($product['brand_slug'] === '') {
            continue;
        }
        $slug = $product['brand_slug'];
        if (!isset($brands[$slug])) {
            $brands[$slug] = ['name' => $product['brand'], 'slug' => $slug, 'count' => 0];
        }
        $brands[$slug]['count']++;
    }
    uasort($brands, function ($a, $b) {
        return [$b['count'], $a['slug']] <=> [$a['count'], $b['slug']];
    });
    return $brands;
}

function product_find(string $id): ?array
{
    $products = catalog()['products'];
    return $products[$id] ?? null;
}

/** Kategori yolundan (örn. "mutfak-aletleri/gida-hazirlama") düğümü ve üst zincirini bulur */
function category_find(string $path): ?array
{
    $level = catalog()['tree'];
    $trail = [];
    $current = '';
    foreach (explode('/', $path) as $segment) {
        $current = ltrim($current . '/' . $segment, '/');
        if (!isset($level[$current])) {
            return null;
        }
        $trail[] = $level[$current];
        $level = $level[$current]['children'];
    }
    return $trail ? ['node' => end($trail), 'trail' => $trail] : null;
}

/**
 * Ürünleri süzer ve sıralar.
 * $filters: category (yol), brand (slug), q (arama), sort (onerilen|ad|ad-ters|fiyat-artan|fiyat-azalan)
 */
function products_filter(array $filters = []): array
{
    $products = catalog()['products'];
    $category = (string) ($filters['category'] ?? '');
    $brand = (string) ($filters['brand'] ?? '');
    $terms = array_filter(explode('-', slugify((string) ($filters['q'] ?? ''))), 'strlen');

    if ($category !== '' || $brand !== '' || $terms) {
        $products = array_filter($products, function ($p) use ($category, $brand, $terms) {
            if ($category !== '' && !in_array($category, $p['paths'], true)) {
                return false;
            }
            if ($brand !== '' && $p['brand_slug'] !== $brand) {
                return false;
            }
            $haystack = str_replace('-', ' ', $p['search']);
            foreach ($terms as $term) {
                if (strpos($haystack, $term) === false) {
                    return false;
                }
            }
            return true;
        });
    }

    switch ((string) ($filters['sort'] ?? '')) {
        case 'ad':
            uasort($products, function ($a, $b) {
                return strcmp(slugify($a['name']), slugify($b['name']));
            });
            break;
        case 'ad-ters':
            uasort($products, function ($a, $b) {
                return strcmp(slugify($b['name']), slugify($a['name']));
            });
            break;
        case 'fiyat-artan':
        case 'fiyat-azalan':
            $dir = $filters['sort'] === 'fiyat-artan' ? 1 : -1;
            uasort($products, function ($a, $b) use ($dir) {
                // Fiyatı olmayanlar her zaman sonda.
                if (($a['price'] > 0) !== ($b['price'] > 0)) {
                    return $a['price'] > 0 ? -1 : 1;
                }
                return $dir * ($a['price'] <=> $b['price']);
            });
            break;
    }
    return $products;
}

/** Aynı kategoriden benzer ürünler */
function products_related(array $product, int $limit = 4): array
{
    $related = [];
    foreach (array_reverse($product['paths']) as $path) {
        foreach (catalog()['products'] as $id => $candidate) {
            if ($id !== $product['id'] && !isset($related[$id]) && in_array($path, $candidate['paths'], true)) {
                $related[$id] = $candidate;
                if (count($related) >= $limit) {
                    return $related;
                }
            }
        }
    }
    return $related;
}

/** Ana sayfada gösterilecek ürünler: her ana kategoriden dönüşümlü seçilir */
function products_featured(int $limit = 8): array
{
    $groups = [];
    foreach (catalog()['products'] as $id => $p) {
        if ($p['images'] && $p['featured']) {
            $groups[$p['paths'][0]][$id] = $p;
        }
    }
    $picked = [];
    while (count($picked) < $limit && $groups) {
        foreach ($groups as $key => &$group) {
            $id = key($group);
            $picked[$id] = array_shift($group);
            if (!$group) {
                unset($groups[$key]);
            }
            if (count($picked) >= $limit) {
                break;
            }
        }
        unset($group);
    }
    return $picked;
}

function product_url(array $product): string
{
    return url('urun.php', ['id' => $product['id']]);
}

function product_has_price(array $product): bool
{
    return cfg('show_prices', false) && $product['price'] > 0;
}

/** Menü ve ana sayfa için ana kategoriler ("Diğer" hariç) */
function main_categories(): array
{
    return array_filter(catalog()['tree'], function ($node) {
        return $node['path'] !== 'diger';
    });
}
