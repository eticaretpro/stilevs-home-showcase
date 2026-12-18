<?php
require __DIR__ . '/includes/bootstrap.php';

$catalog = catalog();
$tree = main_categories();
$brands = $catalog['brands'];

render_header([
    'title'       => 'Kurumsal',
    'nav'         => 'about',
    'canonical'   => abs_url('kurumsal.php'),
    'description' => 'GRANITE Ev Aletleri hakkında: yaklaşımımız, ürün gruplarımız ve markalarımız.',
]);
?>
<section class="pagehead">
    <div class="container">
        <nav class="crumbs" aria-label="Sayfa yolu"><a href="<?= e(url()) ?>">Ana Sayfa</a><span>Kurumsal</span></nav>
        <h1 class="pagehead__title">Evde işini iyi yapan ürünler üretmek için varız.</h1>
    </div>
</section>

<section class="section section--flush">
    <div class="container split">
        <div>
            <p class="eyebrow">Hakkımızda</p>
            <h2 class="section__title">Granite Ev Aletleri</h2>
        </div>
        <div class="split__body prose">
            <p class="lead">Granite; mutfak aletleri, ev temizliği ve elektrikli ev aletleri alanında, günlük hayatı kolaylaştıran ürünleri bir araya getiren bir ev aletleri markasıdır.</p>
            <p>Bir ürünün değerini, kutusundan çıktığı gün değil, yıllar sonra hâlâ aynı işi aynı güvenle yapabilmesi belirler. Bu yüzden ürün gamımızı oluştururken güçlü motorlara, dayanıklı malzemelere ve anlaşılır kullanıma öncelik veriyoruz.</p>
            <p>Blender setlerinden tost makinelerine, elektrikli süpürgelerden ütülere uzanan geniş ürün yelpazemizle; yeni kurulan evlerden yoğun kullanılan mutfaklara kadar farklı ihtiyaçlara cevap veriyoruz.</p>
        </div>
    </div>
</section>

<section class="section section--dark">
    <div class="container">
        <header class="section__head">
            <p class="eyebrow">İlkelerimiz</p>
            <h2 class="section__title">Üç basit ilke</h2>
        </header>
        <ol class="principles">
            <li>
                <span class="principles__no">01</span>
                <h3>Dayanıklılık</h3>
                <p>Malzeme seçiminden montaja kadar her adımda uzun ömür hedeflenir. Ürünlerimiz sık ve yoğun kullanıma göre tasarlanır.</p>
            </li>
            <li>
                <span class="principles__no">02</span>
                <h3>Sade tasarım</h3>
                <p>Gereksiz ayrıntılardan arınmış, her eve uyum sağlayan yalın çizgiler. İyi tasarım, fark edilmeden işini yapandır.</p>
            </li>
            <li>
                <span class="principles__no">03</span>
                <h3>Kolay kullanım</h3>
                <p>Kullanım kılavuzuna ihtiyaç duymadan anlaşılan işlevler, kolay temizlenen parçalar ve pratik saklama çözümleri.</p>
            </li>
        </ol>
    </div>
</section>

<?php if ($tree): ?>
<section class="section">
    <div class="container split">
        <div>
            <p class="eyebrow">Ürün grupları</p>
            <h2 class="section__title">Neler sunuyoruz?</h2>
        </div>
        <div class="split__body">
            <ul class="grouplist">
                <?php foreach ($tree as $main): ?>
                <li>
                    <a class="grouplist__title" href="<?= e(url('urunler.php', ['kategori' => $main['path']])) ?>"><?= e($main['name']) ?> <span><?= (int) $main['count'] ?> ürün</span></a>
                    <?php
                    $leaves = [];
                    foreach ($main['children'] as $top) {
                        foreach ($top['children'] ?: [$top] as $leaf) {
                            $leaves[] = $leaf;
                        }
                    }
                    ?>
                    <?php if ($leaves): ?>
                    <p>
                        <?php foreach ($leaves as $n => $leaf): ?><?= $n ? ', ' : '' ?><a href="<?= e(url('urunler.php', ['kategori' => $leaf['path']])) ?>"><?= e($leaf['name']) ?></a><?php endforeach; ?>
                    </p>
                    <?php endif; ?>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($brands): ?>
<section class="section section--mist" id="markalar">
    <div class="container split">
        <div>
            <p class="eyebrow">Markalarımız</p>
            <h2 class="section__title">Granite çatısı altındaki markalar</h2>
        </div>
        <div class="split__body">
            <ul class="brands__list brands__list--stack">
                <?php foreach ($brands as $brand): ?>
                    <li><a href="<?= e(url('urunler.php', ['marka' => $brand['slug']])) ?>"><?= e($brand['name']) ?><span><?= (int) $brand['count'] ?> ürün <?= icon('arrow') ?></span></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</section>
<?php endif; ?>

<?php cta_band(); render_footer();
