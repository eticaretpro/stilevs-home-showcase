<?php
/**
 * GRANITE — site ayarları.
 * Bu dosyadaki değerleri kendi bilgilerinizle güncelleyin.
 */
defined('GRANITE') || exit;

return [
    // ---- Genel ---------------------------------------------------------
    'site_name' => 'GRANITE',
    'tagline'   => 'Ev Aletleri',
    // Boş bırakılırsa otomatik algılanır. Örn: 'https://www.granite.com.tr'
    'base_url'  => '',

    // ---- Firma / iletişim bilgileri -----------------------------------
    'company' => [
        'legal_name' => 'Granite Ev Aletleri',
        'address'    => 'Adres bilgisi buraya yazılacak',
        'city'       => 'İstanbul, Türkiye',
        'phone'      => '+90 000 000 00 00',
        'email'      => 'info@example.com',
        'hours'      => 'Hafta içi 09:00 – 18:00',
        'whatsapp'   => '',            // Örn: '905001112233' (boşsa gösterilmez)
        'instagram'  => '',            // Tam adres (boşsa gösterilmez)
        'facebook'   => '',
        'linkedin'   => '',
        'youtube'    => '',
    ],

    // ---- İletişim formu ------------------------------------------------
    // Form mesajları her zaman storage/messages.php dosyasına kaydedilir
    // ve aşağıdaki adrese e-posta ile gönderilir.
    'mail_to'   => 'info@example.com',
    'mail_from' => 'no-reply@example.com',   // Alan adınıza ait bir adres olmalı
    // SMTP kullanmak için host doldurun; boşsa sunucunun mail() işlevi kullanılır.
    'smtp' => [
        'host'   => '',
        'port'   => 465,
        'secure' => 'ssl',      // 'ssl' (465), 'tls' (587) veya ''
        'user'   => '',
        'pass'   => '',
    ],

    // ---- Ürün kaynakları (XML) ----------------------------------------
    // Yeni bir marka eklemek için buraya yeni bir satır ekleyin.
    // 'key'   : kısa, benzersiz, küçük harfli ad (ürün adreslerinde kullanılır)
    // 'brand' : boş bırakılırsa XML içindeki <brand> alanı kullanılır
    'feeds' => [
        [
            'key'   => 'stilevs',
            'url'   => 'https://www.stilevs.com/export/c84f5266-0236-4af8-9ca5-61fb21d7d31e',
            'brand' => '',
        ],
    ],
    'cache_ttl' => 6 * 3600,     // Ürünler kaç saniyede bir yenilensin

    // ---- Katalog görünümü ---------------------------------------------
    'show_inactive' => true,     // XML'de active=0 olan ürünler de listelensin mi
    'show_prices'   => false,    // Fiyatlar gösterilsin mi (0 TL olanlar gösterilmez)
    'show_buy_link' => false,    // Ürün detayında mağaza bağlantısı gösterilsin mi
    'per_page'      => 24,

    // cron/refresh.php dosyasını tarayıcıdan çağırmak için anahtar (boşsa yalnızca komut satırı)
    'cron_key' => '',
];
