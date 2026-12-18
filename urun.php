<?php
require __DIR__ . '/includes/bootstrap.php';

$id = (string) ($_GET['id'] ?? '');
$product = (is_string($_GET['id'] ?? null) && preg_match('/^[a-z0-9\-]{1,60}-[A-Za-z0-9_]{1,40}$/', $id)) ? product_find($id) : null;
if ($product === null) {
    render_not_found();
}

$related = products_related($product, 4);
$hasPrice = product_has_price($product);
$leafPath = end($product['paths']);
$description = $product['summary'] !== '' ? $product['summary'] : $product['name'] . ' – GRANITE Ev Aletleri';

$schema = [
    '@context' => 'https://schema.org',
    '@type'    => 'Product',
    'name'     => $product['name'],
    'sku'      => $product['code'],
    'image'    => $product['images'],
    'description' => $description,
    'category' => implode(' > ', $product['cats']),
];
if ($product['brand'] !== '') {
    $schema['brand'] = ['@type' => 'Brand', 'name' => $product['brand']];
}
if ($product['barcode'] !== '') {
    $schema['gtin'] = $product['barcode'];
}
if ($hasPrice) {
    $schema['offers'] = [
        '@type' => 'Offer',
        'price' => number_format($product['price'], 2, '.', ''),
        'priceCurrency' => $product['currency'],
        'url' => abs_url('urun.php', ['id' => $product['id']]),
    ];
}

render_header([
    'title'       => $product['name'],
    'nav'         => 'products',
    'canonical'   => abs_url('urun.php', ['id' => $product['id']]),
    'description' => $description,
    'og_type'     => 'product',
    'og_image'    => $product['images'][0] ?? '',
    'jsonld'      => [array_filter($schema)],
]);
?>
<section class="pagehead pagehead--compact pagehead--plain">
    <div class="container">
        <nav class="crumbs" aria-label="Sayfa yolu">
            <a href="<?= e(url()) ?>">Ana Sayfa</a>
            <a href="<?= e(url('urunler.php')) ?>">Ürünler</a>
            <?php foreach ($product['cats'] as $n => $cat): ?>
                <a href="<?= e(url('urunler.php', ['kategori' => $product['paths'][$n]])) ?>"><?= e($cat) ?></a>
            <?php endforeach; ?>
        </nav>
    </div>
</section>

<article class="product">
    <div class="container product__top">
        <div class="gallery" data-gallery>
            <div class="gallery__stage">
                <?php if ($product['images']): ?>
                    <img data-gallery-main src="<?= e($product['images'][0]) ?>" alt="<?= e($product['name']) ?>" width="1000" height="1000">
                <?php else: ?>
                    <span class="card__noimage">Görsel yok</span>
                <?php endif; ?>
            </div>
            <?php if (count($product['images']) > 1): ?>
            <ul class="gallery__thumbs">
                <?php foreach ($product['images'] as $n => $image): ?>
                <li>
                    <button type="button" data-gallery-thumb="<?= e($image) ?>" class="<?= $n === 0 ? 'is-current' : '' ?>" aria-label="Görsel <?= $n + 1 ?>"<?= $n === 0 ? ' aria-current="true"' : '' ?>>
                        <img src="<?= e($image) ?>" alt="" loading="lazy" width="120" height="120">
                    </button>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php endif; ?>
        </div>

        <div class="product__info">
            <p class="eyebrow">
                <?php if ($product['brand'] !== ''): ?><a href="<?= e(url('urunler.php', ['marka' => $product['brand_slug']])) ?>"><?= e($product['brand']) ?></a> · <?php endif; ?>
                <a href="<?= e(url('urunler.php', ['kategori' => $leafPath])) ?>"><?= e(end($product['cats'])) ?></a>
            </p>
            <h1 class="product__title"><?= e($product['name']) ?></h1>
            <?php if ($hasPrice): ?>
                <p class="product__price">
                    <?php if ($product['list_price'] > $product['price']): ?><del><?= e(format_price($product['list_price'], $product['currency'])) ?></del><?php endif; ?>
                    <?= e(format_price($product['price'], $product['currency'])) ?>
                </p>
            <?php endif; ?>
            <?php if ($product['summary'] !== ''): ?>
                <p class="product__summary"><?= e($product['summary']) ?></p>
            <?php endif; ?>

            <dl class="product__codes">
                <?php if ($product['code'] !== ''): ?><div><dt>Ürün kodu</dt><dd><?= e($product['code']) ?></dd></div><?php endif; ?>
                <?php if ($product['barcode'] !== ''): ?><div><dt>Barkod</dt><dd><?= e($product['barcode']) ?></dd></div><?php endif; ?>
                <?php if ($product['brand'] !== ''): ?><div><dt>Marka</dt><dd><?= e($product['brand']) ?></dd></div><?php endif; ?>
            </dl>

            <div class="product__actions">
                <a class="btn" href="<?= e(url('iletisim.php', ['urun' => $product['id']])) ?>">Bilgi ve Teklif Al <?= icon('arrow') ?></a>
                <?php if (cfg('show_buy_link', false) && $product['link'] !== ''): ?>
                    <a class="btn btn--ghost" href="<?= e($product['link']) ?>" target="_blank" rel="noopener">Mağazada Gör</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if ($product['detail'] !== '' || $product['attrs']): ?>
    <div class="container product__details">
        <?php if ($product['detail'] !== ''): ?>
        <section class="product__block">
            <h2>Ürün açıklaması</h2>
            <div class="prose"><?= $product['detail'] /* önbelleğe alınırken temizlendi */ ?></div>
        </section>
        <?php endif; ?>
        <?php if ($product['attrs']): ?>
        <section class="product__block">
            <h2>Teknik özellikler</h2>
            <dl class="specs">
                <?php foreach ($product['attrs'] as $name => $values): ?>
                <div>
                    <dt><?= e($name) ?></dt>
                    <dd>
                        <?php if (count($values) === 1): ?>
                            <?= e($values[0]) ?>
                        <?php else: ?>
                            <ul><?php foreach ($values as $value): ?><li><?= e($value) ?></li><?php endforeach; ?></ul>
                        <?php endif; ?>
                    </dd>
                </div>
                <?php endforeach; ?>
            </dl>
        </section>
        <?php endif; ?>
    </div>
    <?php endif; ?>
</article>

<?php if ($related): ?>
<section class="section section--mist">
    <div class="container">
        <header class="section__head section__head--row">
            <div>
                <p class="eyebrow">Aynı kategoriden</p>
                <h2 class="section__title">Benzer ürünler</h2>
            </div>
            <a class="link-arrow" href="<?= e(url('urunler.php', ['kategori' => $leafPath])) ?>"><?= e(end($product['cats'])) ?> <?= icon('arrow') ?></a>
        </header>
        <div class="grid grid--4">
            <?php foreach ($related as $item) { product_card($item); } ?>
        </div>
    </div>
</section>
<?php endif; ?>
<?php render_footer();
