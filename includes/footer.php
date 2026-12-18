<?php
defined('GRANITE') || exit;
$company = cfg('company', []);
$tree = main_categories();
$socials = ['instagram' => 'Instagram', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube'];
?>
</main>
<footer class="footer">
    <div class="container">
        <div class="footer__top">
            <div class="footer__brand">
                <img src="<?= e(asset('img/logo-white.png')) ?>" alt="<?= e(cfg('site_name') . ' ' . cfg('tagline')) ?>" width="1377" height="265" loading="lazy">
                <p>Mutfaktan temizliğe, evin her köşesi için güçlü, sade ve uzun ömürlü ev aletleri.</p>
            </div>
            <div class="footer__col">
                <h2>Ürünler</h2>
                <ul>
                    <?php foreach ($tree as $node): ?>
                        <li><a href="<?= e(url('urunler.php', ['kategori' => $node['path']])) ?>"><?= e($node['name']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="footer__col">
                <h2>Kurumsal</h2>
                <ul>
                    <li><a href="<?= e(url('kurumsal.php')) ?>">Hakkımızda</a></li>
                    <li><a href="<?= e(url('kurumsal.php')) ?>#markalar">Markalarımız</a></li>
                    <li><a href="<?= e(url('urunler.php')) ?>">Tüm Ürünler</a></li>
                    <li><a href="<?= e(url('iletisim.php')) ?>">İletişim</a></li>
                </ul>
            </div>
            <div class="footer__col">
                <h2>İletişim</h2>
                <ul>
                    <?php if (!empty($company['phone'])): ?><li><a href="<?= e(tel_href($company['phone'])) ?>"><?= e($company['phone']) ?></a></li><?php endif; ?>
                    <?php if (!empty($company['email'])): ?><li><a href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a></li><?php endif; ?>
                    <?php if (!empty($company['address'])): ?><li><?= e($company['address']) ?><?php if (!empty($company['city'])): ?><br><?= e($company['city']) ?><?php endif; ?></li><?php endif; ?>
                </ul>
            </div>
        </div>
        <div class="footer__bottom">
            <p>© <?= date('Y') ?> <?= e($company['legal_name'] ?? cfg('site_name')) ?>. Tüm hakları saklıdır.</p>
            <ul class="footer__social">
                <?php foreach ($socials as $key => $label): ?>
                    <?php if (!empty($company[$key])): ?>
                        <li><a href="<?= e($company[$key]) ?>" target="_blank" rel="noopener"><?= e($label) ?></a></li>
                    <?php endif; ?>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</footer>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
</body>
</html>
