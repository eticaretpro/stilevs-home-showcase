<?php
/**
 * Küçük denetimler. Çalıştırma: php tests/run.php
 */
if (PHP_SAPI !== 'cli') {
    exit;
}
require dirname(__DIR__) . '/includes/bootstrap.php';

$failed = 0;
$check = function (string $label, $actual, $expected) use (&$failed) {
    $ok = $actual === $expected;
    $failed += $ok ? 0 : 1;
    echo ($ok ? 'OK   ' : 'HATA ') . $label . ($ok ? '' : "\n     beklenen: " . var_export($expected, true) . "\n     gelen   : " . var_export($actual, true)) . "\n";
};

$xml = '<products><product><id>7</id><productCode>K1</productCode><barcode>123</barcode>'
    . '<main_category><![CDATA[Mutfak Aletleri]]></main_category><top_category><![CDATA[İçecek Hazırlama]]></top_category><sub_category><![CDATA[Çay Makinesi]]></sub_category>'
    . '<active>1</active><brand><![CDATA[Stilevs]]></brand><name><![CDATA[çays çay makinesi]]></name><description><![CDATA[Çays Çay Makinesi]]></description>'
    . '<image1>https://example.com/a.webp</image1><image2>javascript:alert(1)</image2><price>0.00</price><listPrice>0.00</listPrice>'
    . '<detail><![CDATA[<div onclick="x()"><p style="color:red">Stilevs <strong>güçlü</strong></p><script>alert(1)</script></div>]]></detail>'
    . '<attributes><attribute><name>Güç</name><value>1500 W</value></attribute><attribute><name>Güç</name><value>1500 W</value></attribute></attributes></product>'
    . '<product><id>8</id><active>0</active><brand>Stilevs</brand><name>Kategorisiz Ürün</name><description></description></product></products>';
$items = parse_feed($xml, 'stilevs');
$first = $items['stilevs-7'] ?? [];

$check('Ürün adresi kaynak adı ve numaradan oluşur', array_keys($items), ['stilevs-7', 'stilevs-8']);
$check('Marka adı değiştirilmeden kalır', $first['brand'] ?? null, 'Stilevs');
$check('Açıklamadaki marka adı değiştirilmez, zararlı kod temizlenir', $first['detail'] ?? null, '<p>Stilevs <strong>güçlü</strong></p>');
$check('Yalnızca geçerli görsel adresleri alınır', $first['images'] ?? null, ['https://example.com/a.webp']);
$check('Kategori yolu Türkçe karakterlerden arındırılır', $first['paths'] ?? null, ['mutfak-aletleri', 'mutfak-aletleri/icecek-hazirlama', 'mutfak-aletleri/icecek-hazirlama/cay-makinesi']);
$check('Yinelenen özellikler tek gösterilir', $first['attrs'] ?? null, ['Güç' => ['1500 W']]);
$check('Kategorisi olmayan ürün "Diğer" altına düşer', $items['stilevs-8']['cats'] ?? null, ['Diğer']);
$check('Bozuk XML reddedilir', parse_feed('<products><product>', 'x'), null);

$tree = build_category_tree($items);
$check('Diğer kategorisi sona gelir', array_keys($tree), ['mutfak-aletleri', 'diger']);
$check('Markalar ürün sayısıyla listelenir', build_brands($items)['stilevs']['count'] ?? null, 2);

$GLOBALS['granite_config']['show_prices'] = true;
$check('Fiyatı 0 olan üründe fiyat gösterilmez', product_has_price($first), false);
$check('Fiyatı olan üründe fiyat gösterilir', product_has_price(['price' => 1199.0] + $first), true);
$GLOBALS['granite_config']['show_prices'] = false;
$check('Fiyat gösterimi kapalıyken fiyat gösterilmez', product_has_price(['price' => 1199.0] + $first), false);
$check('Fiyat biçimi', format_price(1199.0), '1.199 ₺');

echo $failed ? "\n$failed denetim başarısız.\n" : "\nTüm denetimler geçti.\n";
exit($failed ? 1 : 0);
