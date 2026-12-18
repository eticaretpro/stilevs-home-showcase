<?php
require __DIR__ . '/includes/bootstrap.php';

$catalog = catalog();
$tree = $catalog['tree'];
$brands = $catalog['brands'];
$showPrices = (bool) cfg('show_prices', false);

// ---- Filtreler ------------------------------------------------------------
$categoryPath = trim((string) ($_GET['kategori'] ?? ''), '/ ');
$category = null;
if ($categoryPath !== '') {
    $category = preg_match('#^[a-z0-9\-/]{1,200}$#', $categoryPath) ? category_find($categoryPath) : null;
    if ($category === null) {
        render_not_found();
    }
}
$brandSlug = (string) ($_GET['marka'] ?? '');
if (!is_string($_GET['marka'] ?? '') || !isset($brands[$brandSlug])) {
    $brandSlug = '';
}
$query = is_string($_GET['q'] ?? '') ? trim(mb_substr((string) ($_GET['q'] ?? ''), 0, 80)) : '';
$sorts = ['' => 'Önerilen', 'ad' => 'Ada göre (A-Z)', 'ad-ters' => 'Ada göre (Z-A)'];
if ($showPrices) {
    $sorts += ['fiyat-artan' => 'Fiyat (artan)', 'fiyat-azalan' => 'Fiyat (azalan)'];
}
$sort = (string) ($_GET['sirala'] ?? '');
if (!is_string($_GET['sirala'] ?? '') || !isset($sorts[$sort])) {
    $sort = '';
}

$results = products_filter(['category' => $categoryPath, 'brand' => $brandSlug, 'q' => $query, 'sort' => $sort]);
$total = count($results);
$perPage = max(1, (int) cfg('per_page', 24));
$pages = max(1, (int) ceil($total / $perPage));
$pageNo = min($pages, max(1, (int) ($_GET['sayfa'] ?? 1)));
$items = array_slice($results, ($pageNo - 1) * $perPage, $perPage, true);

$filters = ['kategori' => $categoryPath, 'marka' => $brandSlug, 'q' => $query, 'sirala' => $sort];
$listUrl = function (array $override = []) use ($filters) {
    return url('urunler.php', array_merge($filters, $override));
};

$heading = $category ? $category['node']['name'] : 'Tüm Ürünler';
if ($query !== '') {
    $heading = '“' . $query . '” için sonuçlar';
}
$titleParts = [$category ? $category['node']['name'] : 'Ürünler'];
if ($brandSlug !== '') {
    $titleParts[] = $brands[$brandSlug]['name'];
}
if ($pageNo > 1) {
    $titleParts[] = 'Sayfa ' . $pageNo;
}

render_header([
    'title'       => implode(' – ', $titleParts),
    'nav'         => 'products',
    'canonical'   => abs_url('urunler.php', ['kategori' => $categoryPath, 'marka' => $brandSlug, 'sayfa' => $pageNo > 1 ? $pageNo : null]),
    'noindex'     => $query !== '' || $sort !== '',
    'description' => ($category ? $category['node']['name'] . ' kategorisindeki' : 'Tüm') . ' GRANITE Ev Aletleri ürünlerini inceleyin.',
]);
?>
<section class="pagehead pagehead--compact">
    <div class="container">
        <nav class="crumbs" aria-label="Sayfa yolu">
            <a href="<?= e(url()) ?>">Ana Sayfa</a>
            <?php if ($category || $query !== ''): ?><a href="<?= e(url('urunler.php')) ?>">Ürünler</a><?php else: ?><span>Ürünler</span><?php endif; ?>
            <?php if ($category): foreach ($category['trail'] as $n => $node): ?>
                <?php if ($n < count($category['trail']) - 1): ?>
                    <a href="<?= e(url('urunler.php', ['kategori' => $node['path']])) ?>"><?= e($node['name']) ?></a>
                <?php else: ?>
                    <span><?= e($node['name']) ?></span>
                <?php endif; ?>
            <?php endforeach; endif; ?>
        </nav>
        <h1 class="pagehead__title pagehead__title--sm"><?= e($heading) ?></h1>
    </div>
</section>

<section class="section section--flush">
    <div class="container catalog">
        <aside class="catalog__side">
            <details class="filter" open data-filter>
                <summary>Kategoriler</summary>
                <ul class="tree">
                    <li><a class="<?= $category ? '' : 'is-current' ?>" href="<?= e($listUrl(['kategori' => null, 'sayfa' => null])) ?>">Tümü <span><?= count($catalog['products']) ?></span></a></li>
                    <?php foreach ($tree as $main):
                        $mainOpen = $categoryPath === $main['path'] || strpos($categoryPath . '/', $main['path'] . '/') === 0; ?>
                    <li>
                        <a class="<?= $categoryPath === $main['path'] ? 'is-current' : ($mainOpen ? 'is-open' : '') ?>" href="<?= e($listUrl(['kategori' => $main['path'], 'sayfa' => null])) ?>"><?= e($main['name']) ?> <span><?= (int) $main['count'] ?></span></a>
                        <?php if ($mainOpen && $main['children']): ?>
                        <ul>
                            <?php foreach ($main['children'] as $top):
                                $topOpen = strpos($categoryPath . '/', $top['path'] . '/') === 0; ?>
                            <li>
                                <a class="<?= $categoryPath === $top['path'] ? 'is-current' : ($topOpen ? 'is-open' : '') ?>" href="<?= e($listUrl(['kategori' => $top['path'], 'sayfa' => null])) ?>"><?= e($top['name']) ?> <span><?= (int) $top['count'] ?></span></a>
                                <?php if ($topOpen && $top['children']): ?>
                                <ul>
                                    <?php foreach ($top['children'] as $sub): ?>
                                    <li><a class="<?= $categoryPath === $sub['path'] ? 'is-current' : '' ?>" href="<?= e($listUrl(['kategori' => $sub['path'], 'sayfa' => null])) ?>"><?= e($sub['name']) ?> <span><?= (int) $sub['count'] ?></span></a></li>
                                    <?php endforeach; ?>
                                </ul>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </details>

            <?php if (count($brands) > 1): ?>
            <details class="filter" open data-filter>
                <summary>Markalar</summary>
                <ul class="tree">
                    <li><a class="<?= $brandSlug === '' ? 'is-current' : '' ?>" href="<?= e($listUrl(['marka' => null, 'sayfa' => null])) ?>">Tümü</a></li>
                    <?php foreach ($brands as $brand): ?>
                    <li><a class="<?= $brandSlug === $brand['slug'] ? 'is-current' : '' ?>" href="<?= e($listUrl(['marka' => $brand['slug'], 'sayfa' => null])) ?>"><?= e($brand['name']) ?> <span><?= (int) $brand['count'] ?></span></a></li>
                    <?php endforeach; ?>
                </ul>
            </details>
            <?php endif; ?>
        </aside>

        <div class="catalog__main">
            <form class="toolbar" action="<?= e(url('urunler.php')) ?>" method="get">
                <?php if ($categoryPath !== ''): ?><input type="hidden" name="kategori" value="<?= e($categoryPath) ?>"><?php endif; ?>
                <?php if ($brandSlug !== ''): ?><input type="hidden" name="marka" value="<?= e($brandSlug) ?>"><?php endif; ?>
                <p class="toolbar__count"><strong><?= $total ?></strong> ürün<?php if ($brandSlug !== ''): ?> · <?= e($brands[$brandSlug]['name']) ?><?php endif; ?></p>
                <div class="toolbar__search">
                    <label class="sr-only" for="q">Ürünlerde ara</label>
                    <input id="q" type="search" name="q" value="<?= e($query) ?>" placeholder="Ürün adı veya kodu" maxlength="80">
                    <button type="submit" aria-label="Ara"><?= icon('search') ?></button>
                </div>
                <div class="toolbar__sort">
                    <label class="sr-only" for="sirala">Sıralama</label>
                    <select id="sirala" name="sirala" data-autosubmit>
                        <?php foreach ($sorts as $value => $label): ?>
                            <option value="<?= e($value) ?>"<?= $sort === (string) $value ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <?php if ($items): ?>
                <div class="grid grid--3">
                    <?php foreach ($items as $product) { product_card($product); } ?>
                </div>
                <?php pagination($pageNo, $pages, function (int $n) use ($listUrl) {
                    return $listUrl(['sayfa' => $n > 1 ? $n : null]);
                }); ?>
            <?php elseif (!$catalog['products']): ?>
                <div class="empty">
                    <h2>Ürünler şu anda yüklenemiyor</h2>
                    <p>Lütfen kısa bir süre sonra tekrar deneyin.</p>
                </div>
            <?php else: ?>
                <div class="empty">
                    <h2>Aradığınız ölçütlere uygun ürün bulunamadı</h2>
                    <p>Farklı bir arama deneyebilir veya tüm ürünlere göz atabilirsiniz.</p>
                    <a class="btn" href="<?= e(url('urunler.php')) ?>">Tüm ürünleri göster</a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php render_footer();
