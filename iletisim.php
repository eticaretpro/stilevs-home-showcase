<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/mailer.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => strpos(base_url(), 'https://') === 0]);
session_start();

$company = cfg('company', []);
$subjects = ['Genel bilgi', 'Ürün bilgisi ve teklif', 'Bayilik', 'Kurumsal satış', 'Servis ve destek'];
$values = ['ad' => '', 'eposta' => '', 'telefon' => '', 'konu' => $subjects[0], 'mesaj' => '', 'urun' => ''];
$errors = [];
$sent = isset($_GET['durum']) && $_GET['durum'] === 'ok' && !empty($_SESSION['contact_sent']);
unset($_SESSION['contact_sent']);

// Ürün sayfasından gelindiyse konu ve mesajı hazırla.
$productId = is_string($_GET['urun'] ?? null) ? $_GET['urun'] : '';
$product = $productId !== '' ? product_find($productId) : null;
if ($product) {
    $values['urun'] = $product['id'];
    $values['konu'] = $subjects[1];
    $values['mesaj'] = $product['name'] . ($product['code'] !== '' ? ' (' . $product['code'] . ')' : '') . " hakkında bilgi almak istiyorum.\n";
}

/** Formdan gelen alanı güvenle metne çevirir */
$field = function (string $name, int $max) {
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim(mb_substr($value, 0, $max)) : '';
};

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = [
        'ad'      => $field('ad', 100),
        'eposta'  => $field('eposta', 150),
        'telefon' => $field('telefon', 30),
        'konu'    => $field('konu', 60),
        'mesaj'   => $field('mesaj', 4000),
        'urun'    => $field('urun', 100),
    ];
    $product = $values['urun'] !== '' ? product_find($values['urun']) : null;

    $token = $field('_token', 100);
    $validToken = $token !== '' && !empty($_SESSION['contact_token']) && hash_equals($_SESSION['contact_token'], $token);
    $tooFast = (time() - (int) ($_SESSION['contact_time'] ?? 0)) < 3;
    $isBot = $field('website', 200) !== '';

    if (!$validToken) {
        $errors['form'] = 'Oturumunuzun süresi doldu. Lütfen formu yeniden gönderin.';
    } elseif ($tooFast) {
        $errors['form'] = 'Form çok hızlı gönderildi. Lütfen yeniden deneyin.';
    }
    if (mb_strlen($values['ad']) < 2) {
        $errors['ad'] = 'Lütfen adınızı ve soyadınızı yazın.';
    }
    if (!filter_var($values['eposta'], FILTER_VALIDATE_EMAIL)) {
        $errors['eposta'] = 'Lütfen geçerli bir e-posta adresi yazın.';
    }
    if ($values['telefon'] !== '' && !preg_match('/^[0-9+()\s\-]{7,30}$/', $values['telefon'])) {
        $errors['telefon'] = 'Telefon numarası yalnızca rakam içermelidir.';
    }
    if (!in_array($values['konu'], $subjects, true)) {
        $values['konu'] = $subjects[0];
    }
    if (mb_strlen($values['mesaj']) < 10) {
        $errors['mesaj'] = 'Lütfen mesajınızı biraz daha ayrıntılı yazın.';
    }
    if (empty($_POST['onay'])) {
        $errors['onay'] = 'Devam etmek için onay vermeniz gerekir.';
    }

    if (!$errors) {
        $delivered = true;
        if (!$isBot) {
            $record = [
                'tarih'   => date('Y-m-d H:i:s'),
                'ad'      => $values['ad'],
                'eposta'  => $values['eposta'],
                'telefon' => $values['telefon'],
                'konu'    => $values['konu'],
                'urun'    => $product ? $product['name'] . ' [' . $product['code'] . ']' : '',
                'mesaj'   => $values['mesaj'],
                'ip'      => $_SERVER['REMOTE_ADDR'] ?? '',
            ];
            $log = STORAGE . '/messages.php';
            if (!is_file($log)) {
                @file_put_contents($log, "<?php exit; ?>\n", LOCK_EX);
            }
            $saved = @file_put_contents($log, json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n", FILE_APPEND | LOCK_EX) !== false;

            $body = "Web sitesi iletişim formundan yeni bir mesaj aldınız.\n\n"
                . 'Ad Soyad : ' . $record['ad'] . "\n"
                . 'E-posta  : ' . $record['eposta'] . "\n"
                . 'Telefon  : ' . ($record['telefon'] ?: '-') . "\n"
                . 'Konu     : ' . $record['konu'] . "\n"
                . ($record['urun'] !== '' ? 'Ürün     : ' . $record['urun'] . "\n" : '')
                . 'Tarih    : ' . $record['tarih'] . "\n\n"
                . "Mesaj:\n" . $record['mesaj'] . "\n";
            $mailed = send_mail((string) cfg('mail_to', ''), 'İletişim formu: ' . $record['konu'] . ' – ' . $record['ad'], $body, $record['eposta']);
            $delivered = $saved || $mailed;
        }

        if ($delivered) {
            unset($_SESSION['contact_token']);
            $_SESSION['contact_sent'] = true;
            header('Location: ' . url('iletisim.php', ['durum' => 'ok']) . '#form', true, 303);
            exit;
        }
        $errors['form'] = 'Mesajınız şu anda iletilemedi. Lütfen telefon veya e-posta ile bize ulaşın.';
    }
}

if (empty($_SESSION['contact_token'])) {
    $_SESSION['contact_token'] = bin2hex(random_bytes(16));
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    $_SESSION['contact_time'] = time();
}

$attr = function (string $name) use ($errors) {
    return isset($errors[$name]) ? ' aria-invalid="true" aria-describedby="hata-' . $name . '"' : '';
};
$error = function (string $name) use ($errors) {
    return isset($errors[$name]) ? '<p class="field__error" id="hata-' . $name . '">' . e($errors[$name]) . '</p>' : '';
};

render_header([
    'title'       => 'İletişim',
    'nav'         => 'contact',
    'canonical'   => abs_url('iletisim.php'),
    'description' => 'GRANITE Ev Aletleri iletişim bilgileri ve iletişim formu. Ürün bilgisi, bayilik ve kurumsal satış için bize yazın.',
]);
?>
<section class="pagehead">
    <div class="container">
        <nav class="crumbs" aria-label="Sayfa yolu"><a href="<?= e(url()) ?>">Ana Sayfa</a><span>İletişim</span></nav>
        <h1 class="pagehead__title">Size nasıl yardımcı olabiliriz?</h1>
    </div>
</section>

<section class="section section--flush">
    <div class="container contact">
        <div class="contact__info">
            <p class="lead">Ürünlerimiz, bayilik ve kurumsal satış konularındaki sorularınız için bize ulaşın.</p>
            <ul class="contact__list">
                <?php if (!empty($company['phone'])): ?>
                <li><?= icon('phone') ?><div><span>Telefon</span><a href="<?= e(tel_href($company['phone'])) ?>"><?= e($company['phone']) ?></a></div></li>
                <?php endif; ?>
                <?php if (!empty($company['email'])): ?>
                <li><?= icon('mail') ?><div><span>E-posta</span><a href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a></div></li>
                <?php endif; ?>
                <?php if (!empty($company['address'])): ?>
                <li><?= icon('pin') ?><div><span>Adres</span><p><?= e($company['address']) ?><?php if (!empty($company['city'])): ?><br><?= e($company['city']) ?><?php endif; ?></p></div></li>
                <?php endif; ?>
                <?php if (!empty($company['hours'])): ?>
                <li><?= icon('clock') ?><div><span>Çalışma saatleri</span><p><?= e($company['hours']) ?></p></div></li>
                <?php endif; ?>
            </ul>
            <?php if (!empty($company['whatsapp'])): ?>
                <a class="btn btn--ghost" href="https://wa.me/<?= e(preg_replace('/\D/', '', $company['whatsapp'])) ?>" target="_blank" rel="noopener">WhatsApp ile yazın</a>
            <?php endif; ?>
        </div>

        <div class="contact__form" id="form">
            <?php if ($sent): ?>
                <div class="notice notice--ok" role="status">
                    <h2>Mesajınız bize ulaştı</h2>
                    <p>İlginiz için teşekkür ederiz. En kısa sürede size dönüş yapacağız.</p>
                    <a class="link-arrow" href="<?= e(url('urunler.php')) ?>">Ürünlere göz atın <?= icon('arrow') ?></a>
                </div>
            <?php else: ?>
                <?php if (isset($errors['form'])): ?>
                    <div class="notice notice--error" role="alert"><p><?= e($errors['form']) ?></p></div>
                <?php elseif ($errors): ?>
                    <div class="notice notice--error" role="alert"><p>Lütfen işaretli alanları kontrol edin.</p></div>
                <?php endif; ?>
                <?php if ($product): ?>
                    <p class="contact__product">İlgili ürün: <a href="<?= e(product_url($product)) ?>"><?= e($product['name']) ?></a></p>
                <?php endif; ?>
                <form method="post" action="<?= e(url('iletisim.php')) ?>#form" novalidate>
                    <input type="hidden" name="_token" value="<?= e($_SESSION['contact_token']) ?>">
                    <input type="hidden" name="urun" value="<?= e($values['urun']) ?>">
                    <div class="field field--trap" aria-hidden="true">
                        <label for="website">Web siteniz</label>
                        <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
                    </div>
                    <div class="fields">
                        <div class="field">
                            <label for="ad">Ad Soyad *</label>
                            <input type="text" id="ad" name="ad" value="<?= e($values['ad']) ?>" maxlength="100" autocomplete="name" required<?= $attr('ad') ?>>
                            <?= $error('ad') ?>
                        </div>
                        <div class="field">
                            <label for="eposta">E-posta *</label>
                            <input type="email" id="eposta" name="eposta" value="<?= e($values['eposta']) ?>" maxlength="150" autocomplete="email" required<?= $attr('eposta') ?>>
                            <?= $error('eposta') ?>
                        </div>
                        <div class="field">
                            <label for="telefon">Telefon</label>
                            <input type="tel" id="telefon" name="telefon" value="<?= e($values['telefon']) ?>" maxlength="30" autocomplete="tel"<?= $attr('telefon') ?>>
                            <?= $error('telefon') ?>
                        </div>
                        <div class="field">
                            <label for="konu">Konu</label>
                            <select id="konu" name="konu">
                                <?php foreach ($subjects as $subject): ?>
                                    <option<?= $values['konu'] === $subject ? ' selected' : '' ?>><?= e($subject) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="mesaj">Mesajınız *</label>
                        <textarea id="mesaj" name="mesaj" rows="6" maxlength="4000" required<?= $attr('mesaj') ?>><?= e($values['mesaj']) ?></textarea>
                        <?= $error('mesaj') ?>
                    </div>
                    <div class="field field--check">
                        <label>
                            <input type="checkbox" name="onay" value="1"<?= !empty($_POST['onay']) ? ' checked' : '' ?><?= $attr('onay') ?>>
                            <span>Paylaştığım bilgilerin, talebimin yanıtlanması amacıyla kullanılmasını kabul ediyorum.</span>
                        </label>
                        <?= $error('onay') ?>
                    </div>
                    <button class="btn" type="submit">Mesajı Gönder <?= icon('arrow') ?></button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php render_footer();
