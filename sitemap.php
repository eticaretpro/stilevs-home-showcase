<?php
require __DIR__ . '/includes/bootstrap.php';

$catalog = catalog();
$urls = [abs_url(), abs_url('kurumsal.php'), abs_url('urunler.php'), abs_url('iletisim.php')];
$walk = function (array $level) use (&$walk, &$urls) {
    foreach ($level as $node) {
        $urls[] = abs_url('urunler.php', ['kategori' => $node['path']]);
        $walk($node['children']);
    }
};
$walk($catalog['tree']);
foreach ($catalog['products'] as $product) {
    $urls[] = abs_url('urun.php', ['id' => $product['id']]);
}

header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($urls as $address) {
    echo '  <url><loc>' . htmlspecialchars($address, ENT_XML1) . '</loc></url>' . "\n";
}
echo '</urlset>' . "\n";
