<?php
require_once __DIR__ . '/includes/bootstrap.php';
http_response_code(404);
render_header(['title' => 'Sayfa bulunamadı', 'noindex' => true]);
?>
<section class="notfound">
    <div class="container">
        <p class="notfound__code">404</p>
        <h1>Aradığınız sayfa bulunamadı</h1>
        <p>Sayfa kaldırılmış, adı değişmiş veya adres yanlış yazılmış olabilir.</p>
        <div class="hero__actions">
            <a class="btn" href="<?= e(url()) ?>">Ana Sayfaya Dön</a>
            <a class="btn btn--ghost" href="<?= e(url('urunler.php')) ?>">Ürünleri İncele</a>
        </div>
    </div>
</section>
<?php render_footer();
