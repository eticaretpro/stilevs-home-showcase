<?php
/**
 * Ortak başlangıç dosyası: ayarlar ve yardımcı işlevler.
 */
if (!defined('GRANITE')) {
    if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
        exit;
    }
    define('GRANITE', true);
}

error_reporting(E_ALL);
ini_set('display_errors', '0');
mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Istanbul');

define('ROOT', dirname(__DIR__));
define('STORAGE', ROOT . '/storage');

$GLOBALS['granite_config'] = require __DIR__ . '/config.php';

/** Ayar oku: cfg('company.phone') */
function cfg(string $key, $default = null)
{
    $value = $GLOBALS['granite_config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** HTML kaçış */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Sitenin kök adresi (sonunda / yok) */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = rtrim((string) cfg('base_url', ''), '/');
    if ($configured !== '') {
        return $base = $configured;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);
    $host = preg_replace('/[^A-Za-z0-9\.\-:\[\]]/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
    return $base = ($https ? 'https' : 'http') . '://' . $host . base_path();
}

/** Sitenin kurulu olduğu klasör yolu (kökteyse boş) */
function base_path(): string
{
    static $path = null;
    if ($path !== null) {
        return $path;
    }
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $root = realpath(ROOT) ?: ROOT;
    if ($docRoot !== '' && strpos($root, $docRoot) === 0) {
        $rel = str_replace('\\', '/', substr($root, strlen($docRoot)));
        return $path = rtrim('/' . ltrim($rel, '/'), '/');
    }
    return $path = '';
}

/** Site içi bağlantı: url('urunler.php', ['q' => 'kettle']) */
function url(string $page = '', array $params = []): string
{
    $params = array_filter($params, function ($v) {
        return $v !== null && $v !== '' && $v !== false;
    });
    $query = $params ? '?' . http_build_query($params) : '';
    return base_path() . '/' . ltrim($page, '/') . $query;
}

function abs_url(string $page = '', array $params = []): string
{
    return base_url() . substr(url($page, $params), strlen(base_path()));
}

/** Sürüm ekli statik dosya adresi */
function asset(string $path): string
{
    $file = ROOT . '/assets/' . ltrim($path, '/');
    $version = is_file($file) ? '?v=' . filemtime($file) : '';
    return base_path() . '/assets/' . ltrim($path, '/') . $version;
}

/** Türkçe karakterleri sadeleştirerek adres/arama dostu metin üretir */
function slugify(string $text): string
{
    $map = [
        'ç' => 'c', 'Ç' => 'c', 'ğ' => 'g', 'Ğ' => 'g', 'ı' => 'i', 'I' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o', 'ş' => 's', 'Ş' => 's', 'ü' => 'u', 'Ü' => 'u',
        'â' => 'a', 'Â' => 'a', 'î' => 'i', 'Î' => 'i', 'û' => 'u', 'Û' => 'u', '&' => ' ve ',
    ];
    $text = strtolower(strtr($text, $map));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string) $text, '-');
}

/** Metni kelime sınırında kısaltır */
function excerpt(string $text, int $limit = 160): string
{
    $text = trim(preg_replace('/\s+/u', ' ', $text));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    $cut = mb_substr($text, 0, $limit);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > $limit * 0.6) {
        $cut = mb_substr($cut, 0, $space);
    }
    return rtrim($cut, " ,.;:-") . '…';
}

function format_price(float $amount, string $currency = 'TRY'): string
{
    $symbols = ['TRY' => '₺', 'TL' => '₺', 'USD' => '$', 'EUR' => '€'];
    $formatted = number_format($amount, fmod($amount, 1.0) == 0.0 ? 0 : 2, ',', '.');
    $symbol = $symbols[strtoupper($currency)] ?? $currency;
    return $symbol === '₺' ? $formatted . ' ₺' : $symbol . $formatted;
}

/** Telefon numarasını tel: bağlantısına uygun hale getirir */
function tel_href(string $phone): string
{
    return 'tel:' . preg_replace('/[^0-9+]/', '', $phone);
}

/** Sayfa şablonu: başlık */
function render_header(array $page = []): void
{
    $GLOBALS['granite_page'] = $page;
    require __DIR__ . '/header.php';
}

function render_footer(): void
{
    require __DIR__ . '/footer.php';
}

/** 404 sayfasını gösterip çıkar */
function render_not_found(): void
{
    http_response_code(404);
    require ROOT . '/404.php';
    exit;
}

require __DIR__ . '/catalog.php';
require __DIR__ . '/partials.php';
