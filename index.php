<?php
require __DIR__ . '/includes/bootstrap.php';

$catalog = catalog();
$tree = main_categories();
$brands = $catalog['brands'];
$featured = products_featured(8);
$productCount = count($catalog['products']);
$groupCount = 0;
foreach ($tree as $main) {
    $groupCount += $main['children'] ? array_sum(array_map(function ($top) {
        return max(1, count($top['children']));
    }, $main['children'])) : 1;
}

render_header([
    'nav'         => 'home',
    'canonical'   => abs_url(),
    'description' => 'GRANITE Ev Aletleri: mutfak aletleri, ev temizliği ürünleri ve elektrikli ev aletlerinde güçlü, sade ve dayanıklı çözümler.',
    'jsonld'      => [[
        '@context' => 'https://schema.org',
        '@type'    => 'Organization',
        'name'     => cfg('company.legal_name'),
        'url'      => abs_url(),
        'logo'     => base_url() . '/assets/img/logo.png',
    ]],
]);
?>
<section class="hero">
    <div class="container">
        <p class="eyebrow">Granite Ev Aletleri</p>
        <h1 class="hero__title">Evin her köşesi için <span>sağlam</span> teknoloji.</h1>
        <div class="hero__row">
            <p class="hero__lead">Mutfaktan temizliğe, kişisel bakımdan çeyiz setlerine; günlük hayatı kolaylaştıran, güçlü ve uzun ömürlü ev aletleri.</p>
            <div class="hero__actions">
                <a class="btn" href="<?= e(url('urunler.php')) ?>">Ürünleri İncele <?= icon('arrow') ?></a>
                <a class="btn btn--ghost" href="<?= e(url('kurumsal.php')) ?>">Kurumsal</a>
            </div>
        </div>
        <?php if ($productCount): ?>
        <dl class="stats">
            <div><dt><?= $productCount ?></dt><dd>Ürün</dd></div>
            <div><dt><?= $groupCount ?></dt><dd>Ürün grubu</dd></div>
            <div><dt><?= count($tree) ?></dt><dd>Ana kategori</dd></div>
            <div><dt><?= count($brands) ?></dt><dd>Marka</dd></div>
        </dl>
        <?php endif; ?>
    </div>
</section>

<?php if ($tree): ?>
<section class="section section--dark">
    <div class="container">
        <header class="section__head">
            <p class="eyebrow">Kategoriler</p>
            <h2 class="section__title">Ürün dünyamız</h2>
        </header>
        <ol class="catlist">
            <?php $i = 0; foreach ($tree as $main): $i++; ?>
            <li>
                <a class="catlist__item" href="<?= e(url('urunler.php', ['kategori' => $main['path']])) ?>">
                    <span class="catlist__no"><?= sprintf('%02d', $i) ?></span>
                    <span class="catlist__name"><?= e($main['name']) ?></span>
                    <span class="catlist__subs"><?= e(implode(' · ', array_column($main['children'], 'name'))) ?></span>
                    <span class="catlist__count"><?= (int) $main['count'] ?> ürün</span>
                    <span class="catlist__arrow"><?= icon('arrow') ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ol>
    </div>
</section>
<?php endif; ?>

<?php if ($featured): ?>
<section class="section">
    <div class="container">
        <header class="section__head section__head--row">
            <div>
                <p class="eyebrow">Seçki</p>
                <h2 class="section__title">Öne çıkan ürünler</h2>
            </div>
            <a class="link-arrow" href="<?= e(url('urunler.php')) ?>">Tüm ürünler <?= icon('arrow') ?></a>
        </header>
        <div class="grid grid--4">
            <?php foreach ($featured as $product) { product_card($product); } ?>
        </div>
    </div>
</section>
<?php elseif (!$productCount): ?>
<section class="section">
    <div class="container">
        <div class="empty">
            <h2>Ürünler şu anda yüklenemiyor</h2>
            <p>Lütfen kısa bir süre sonra tekrar deneyin.</p>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section section--mist">
    <div class="container split">
        <div>
            <p class="eyebrow">Yaklaşımımız</p>
            <h2 class="section__title">Gösterişten uzak, işini iyi yapan ürünler.</h2>
        </div>
        <div class="split__body">
            <p class="lead">Granite, evde gerçekten kullanılan ürünlere odaklanır. Güçlü motorlar, dayanıklı malzemeler ve herkesin kolayca kullanabileceği sade tasarımlar bizim için önceliktir.</p>
            <ul class="values">
                <li><strong>Dayanıklılık</strong><span>Yıllarca kullanılmak üzere seçilmiş malzeme ve işçilik.</span></li>
                <li><strong>Sade tasarım</strong><span>Her mutfağa ve her eve uyan yalın çizgiler.</span></li>
                <li><strong>Kolay kullanım</strong><span>Karmaşık olmayan, ilk kullanımda anlaşılan işlevler.</span></li>
            </ul>
            <a class="link-arrow" href="<?= e(url('kurumsal.php')) ?>">Kurumsal sayfasına git <?= icon('arrow') ?></a>
        </div>
    </div>
</section>

<?php if ($brands): ?>
<section class="section section--tight">
    <div class="container brands">
        <p class="eyebrow">Markalarımız</p>
        <ul class="brands__list">
            <?php foreach ($brands as $brand): ?>
                <li><a href="<?= e(url('urunler.php', ['marka' => $brand['slug']])) ?>"><?= e($brand['name']) ?><span><?= (int) $brand['count'] ?> ürün</span></a></li>
            <?php endforeach; ?>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php cta_band(); render_footer();
