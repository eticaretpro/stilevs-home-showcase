<?php
/**
 * Ürünleri XML kaynaklarından hemen yeniler.
 * Komut satırı : php cron/refresh.php
 * Tarayıcı/URL : cron/refresh.php?key=AYARLARDAKI_ANAHTAR  (config.php > cron_key)
 */
require dirname(__DIR__) . '/includes/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    $key = (string) cfg('cron_key', '');
    if ($key === '' || !is_string($_GET['key'] ?? null) || !hash_equals($key, $_GET['key'])) {
        http_response_code(403);
        exit('Yetkisiz');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

$file = catalog_cache_file();
$old = is_file($file) ? @include $file : null;
$data = catalog_rebuild(is_array($old) && isset($old['products']) ? $old : null, true);

if ($data === null) {
    echo "HATA: Ürünler alınamadı.\n";
    exit(1);
}
echo ($data['ok'] ? 'Tamam' : 'UYARI: Kaynağa ulaşılamadı, eldeki ürünler kullanıldı') . ': ' . count($data['products']) . " ürün.\n";
