<?php
defined('GRANITE') || exit;
$page = $GLOBALS['granite_page'] ?? [];
$siteName = cfg('site_name', 'GRANITE');
$fullName = $siteName . ' ' . cfg('tagline', '');
$title = !empty($page['title']) ? $page['title'] . ' | ' . $fullName : $fullName;
$description = $page['description'] ?? 'GRANITE Ev Aletleri: mutfak aletleri, ev temizliği ürünleri ve elektrikli ev aletlerinde güçlü, sade ve dayanıklı çözümler.';
$canonical = $page['canonical'] ?? '';
$nav = $page['nav'] ?? '';
$ogImage = $page['og_image'] ?? '';
$tree = main_categories();
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title) ?></title>
    <meta name="description" content="<?= e($description) ?>">
    <?php if (!empty($page['noindex'])): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
    <?php if ($canonical !== ''): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
    <meta property="og:site_name" content="<?= e($fullName) ?>">
    <meta property="og:title" content="<?= e($page['title'] ?? $fullName) ?>">
    <meta property="og:description" content="<?= e($description) ?>">
    <meta property="og:type" content="<?= e($page['og_type'] ?? 'website') ?>">
    <?php if ($canonical !== ''): ?><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
    <?php if ($ogImage !== ''): ?><meta property="og:image" content="<?= e($ogImage) ?>"><?php endif; ?>
    <meta name="theme-color" content="#0a0a0a">
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('img/favicon.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo:wdth,wght@62..125,300..800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <?php foreach ((array) ($page['jsonld'] ?? []) as $schema): ?>
    <script type="application/ld+json"><?= json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <?php endforeach; ?>
</head>
<body>
<a class="skip-link" href="#icerik">İçeriğe geç</a>
<header class="header" data-header>
    <div class="container header__inner">
        <a class="header__logo" href="<?= e(url()) ?>" aria-label="<?= e($fullName) ?> ana sayfa">
            <img src="<?= e(asset('img/logo.png')) ?>" alt="<?= e($fullName) ?>" width="1377" height="265">
        </a>

        <nav class="nav" id="menu" data-nav aria-label="Ana menü">
            <ul class="nav__list">
                <li><a class="nav__link<?= $nav === 'home' ? ' is-active' : '' ?>" href="<?= e(url()) ?>">Ana Sayfa</a></li>
                <li><a class="nav__link<?= $nav === 'about' ? ' is-active' : '' ?>" href="<?= e(url('kurumsal.php')) ?>">Kurumsal</a></li>
                <li class="nav__item--has-sub">
                    <a class="nav__link<?= $nav === 'products' ? ' is-active' : '' ?>" href="<?= e(url('urunler.php')) ?>">Ürünler</a>
                    <?php if ($tree): ?>
                    <ul class="nav__sub">
                        <?php foreach ($tree as $node): ?>
                            <li><a href="<?= e(url('urunler.php', ['kategori' => $node['path']])) ?>"><?= e($node['name']) ?><span><?= (int) $node['count'] ?></span></a></li>
                        <?php endforeach; ?>
                        <li class="nav__sub-all"><a href="<?= e(url('urunler.php')) ?>">Tüm ürünler <?= icon('arrow') ?></a></li>
                    </ul>
                    <?php endif; ?>
                </li>
                <li><a class="nav__link<?= $nav === 'contact' ? ' is-active' : '' ?>" href="<?= e(url('iletisim.php')) ?>">İletişim</a></li>
            </ul>
            <form class="nav__search" action="<?= e(url('urunler.php')) ?>" method="get" role="search">
                <label class="sr-only" for="nav-q">Ürün ara</label>
                <input id="nav-q" type="search" name="q" placeholder="Ürün ara" maxlength="80" autocomplete="off">
                <button type="submit" aria-label="Ara"><?= icon('search') ?></button>
            </form>
        </nav>

        <button class="header__toggle" type="button" data-nav-toggle aria-controls="menu" aria-expanded="false" aria-label="Menüyü aç">
            <span class="header__toggle-open"><?= icon('menu') ?></span>
            <span class="header__toggle-close"><?= icon('close') ?></span>
        </button>
    </div>
</header>
<main id="icerik">
