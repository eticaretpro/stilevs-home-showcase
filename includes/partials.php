<?php
/**
 * Tekrar kullanılan arayüz parçaları.
 */
defined('GRANITE') || exit;

function icon(string $name): string
{
    $paths = [
        'arrow'  => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'menu'   => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'  => '<path d="M6 6l12 12M18 6 6 18"/>',
        'chevron' => '<path d="m9 6 6 6-6 6"/>',
        'phone'  => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'mail'   => '<rect x="3" y="5" width="18" height="14" rx="1"/><path d="m3 7 9 6 9-6"/>',
        'pin'    => '<path d="M12 21s7-6.2 7-11a7 7 0 1 0-14 0c0 4.800 7 11 7 11z"/><circle cx="12" cy="10" r="2.500"/>',
        'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.500" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

function product_card(array $p): void
{
    ?>
    <a class="card" href="<?= e(product_url($p)) ?>">
        <span class="card__media">
            <?php if ($p['images']): ?>
                <img src="<?= e($p['images'][0]) ?>" alt="<?= e($p['name']) ?>" loading="lazy" decoding="async" width="600" height="600">
            <?php else: ?>
                <span class="card__noimage">Görsel yok</span>
            <?php endif; ?>
        </span>
        <span class="card__body">
            <span class="card__meta">
                <?php if ($p['brand'] !== ''): ?><span><?= e($p['brand']) ?></span><?php endif; ?>
                <span><?= e(end($p['cats'])) ?></span>
            </span>
            <span class="card__name"><?= e($p['name']) ?></span>
            <?php if (product_has_price($p)): ?>
                <span class="card__price"><?= e(format_price($p['price'], $p['currency'])) ?></span>
            <?php endif; ?>
        </span>
    </a>
    <?php
}

/** Sayfa numaraları: 1 … 4 5 6 … 12 */
function pagination(int $current, int $total, callable $link): void
{
    if ($total <= 1) {
        return;
    }
    $pages = [];
    for ($i = 1; $i <= $total; $i++) {
        if ($i === 1 || $i === $total || abs($i - $current) <= 1) {
            $pages[] = $i;
        } elseif (end($pages) !== null) {
            $pages[] = null;
        }
    }
    ?>
    <nav class="pagination" aria-label="Sayfalar">
        <?php if ($current > 1): ?>
            <a class="pagination__step" href="<?= e($link($current - 1)) ?>" rel="prev">Önceki</a>
        <?php endif; ?>
        <?php foreach ($pages as $page): ?>
            <?php if ($page === null): ?>
                <span class="pagination__gap">…</span>
            <?php elseif ($page === $current): ?>
                <span class="pagination__page is-current" aria-current="page"><?= $page ?></span>
            <?php else: ?>
                <a class="pagination__page" href="<?= e($link($page)) ?>"><?= $page ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($current < $total): ?>
            <a class="pagination__step" href="<?= e($link($current + 1)) ?>" rel="next">Sonraki</a>
        <?php endif; ?>
    </nav>
    <?php
}

/** Sayfa sonlarındaki siyah çağrı şeridi */
function cta_band(string $title = 'Bayilik ve kurumsal satış için bizimle iletişime geçin.', string $text = 'Ürünlerimiz, toplu alımlar ve iş birlikleri hakkında ekibimiz size yardımcı olmaya hazır.'): void
{
    ?>
    <section class="cta">
        <div class="container cta__inner">
            <div>
                <h2 class="cta__title"><?= e($title) ?></h2>
                <p class="cta__text"><?= e($text) ?></p>
            </div>
            <a class="btn btn--light" href="<?= e(url('iletisim.php')) ?>">İletişime Geç <?= icon('arrow') ?></a>
        </div>
    </section>
    <?php
}
