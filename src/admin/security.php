<?php
/**
 * Login security: image captcha, two-factor authentication (TOTP, RFC 6238) with recovery codes,
 * and session time limits. No external services: the captcha is drawn with GD on this server and
 * the 2FA codes work with any authenticator app (Google Authenticator, Microsoft Authenticator, ...).
 */
declare(strict_types=1);

const SESSION_IDLE = 2 * 3600;      // log out after 2 hours without activity
const SESSION_MAX = 12 * 3600;      // and at the latest 12 hours after logging in
const CAPTCHA_CHARS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789'; // no 0/O, 1/I/L look-alikes

/* ---------------- Captcha ---------------- */

/** GET /admin/captcha: a fresh image; the answer is kept (hashed) in the session for 10 minutes */
function admin_captcha_image(): never
{
    $code = '';
    for ($i = 0; $i < 5; $i++) $code .= CAPTCHA_CHARS[random_int(0, strlen(CAPTCHA_CHARS) - 1)];
    $_SESSION['captcha'] = ['h' => hash('sha256', $code), 't' => time()];
    header('Cache-Control: no-store');
    if (!function_exists('imagecreatetruecolor')) {
        // Without GD: an SVG with the letters drawn as text, still unreadable to simple bots
        header('Content-Type: image/svg+xml');
        $chars = '';
        foreach (str_split($code) as $i => $c) $chars .= '<text x="' . (18 + $i * 30) . '" y="' . random_int(36, 42) . '" transform="rotate(' . random_int(-15, 15) . ' ' . (18 + $i * 30) . ' 36)">' . $c . '</text>';
        echo '<svg xmlns="http://www.w3.org/2000/svg" width="180" height="56" viewBox="0 0 180 56"><rect width="180" height="56" fill="#f3f3f1"/><g font-family="sans-serif" font-size="28" font-weight="700" fill="#222">' . $chars . '</g></svg>';
        exit;
    }
    $w = 180; $h = 56;
    $img = imagecreatetruecolor($w, $h);
    imagefill($img, 0, 0, imagecolorallocate($img, 243, 243, 241));
    for ($i = 0; $i < 6; $i++) {
        $c = imagecolorallocate($img, random_int(150, 200), random_int(150, 200), random_int(150, 200));
        imagesetthickness($img, random_int(1, 2));
        imageline($img, random_int(0, $w), random_int(0, $h), random_int(0, $w), random_int(0, $h), $c);
    }
    for ($i = 0; $i < 260; $i++) imagesetpixel($img, random_int(0, $w - 1), random_int(0, $h - 1), imagecolorallocate($img, random_int(120, 210), random_int(120, 210), random_int(120, 210)));
    $font = ROOT . '/src/fonts/captcha.ttf';
    $ttf = function_exists('imagettftext') && is_file($font);
    foreach (str_split($code) as $i => $ch) {
        $col = imagecolorallocate($img, random_int(10, 60), random_int(10, 60), random_int(10, 60));
        if ($ttf) imagettftext($img, random_int(22, 27), random_int(-18, 18), 16 + $i * 31 + random_int(-3, 3), random_int(37, 44), $col, $font, $ch);
        else imagestring($img, 5, 22 + $i * 30, random_int(16, 26), $ch, $col);
    }
    imagesetthickness($img, 1);
    imagearc($img, random_int(40, 140), random_int(20, 40), random_int(120, 200), random_int(30, 60), random_int(0, 90), random_int(180, 300), imagecolorallocate($img, 90, 90, 90));
    header('Content-Type: image/png');
    imagepng($img);
    imagedestroy($img);
    exit;
}

/** Checks the typed captcha. One try per image: the stored answer is always discarded. */
function captcha_ok(string $typed): bool
{
    $c = $_SESSION['captcha'] ?? null;
    unset($_SESSION['captcha']);
    if (!$c || time() - $c['t'] > 600) return false;
    return hash_equals($c['h'], hash('sha256', strtoupper(preg_replace('/\s+/', '', $typed))));
}

function captcha_field(): string
{
    return '<div class="field captcha"><label class="lbl" for="cap">Rasmdagi belgilar</label>'
        . '<div class="cap-row"><img src="/admin/captcha?' . bin2hex(random_bytes(3)) . '" alt="Xavfsizlik rasmi: 5 ta harf va raqam" width="180" height="56" data-captcha/>'
        . '<button class="ib" type="button" data-captcha-refresh title="Boshqa rasm" aria-label="Boshqa rasm">' . icon('refresh-cw') . '</button></div>'
        . '<input id="cap" name="captcha" autocomplete="off" autocapitalize="characters" spellcheck="false" required maxlength="8" placeholder="Masalan: K7P2X"/></div>';
}

/* ---------------- TOTP (authenticator apps) ---------------- */

function base32_encode(string $bin): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 5) as $chunk) $out .= $alpha[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}

function base32_decode(string $b32): string
{
    $alpha = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split(strtoupper(preg_replace('/[^A-Za-z2-7]/', '', $b32))) as $c) $bits .= str_pad(decbin(strpos($alpha, $c)), 5, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
    return $out;
}

function totp_new_secret(): string
{
    return base32_encode(random_bytes(20));
}

function totp_code(string $secret, int $step): string
{
    $hash = hash_hmac('sha1', pack('N*', 0, $step), base32_decode($secret), true);
    $o = ord($hash[19]) & 0x0f;
    $n = ((ord($hash[$o]) & 0x7f) << 24) | (ord($hash[$o + 1]) << 16) | (ord($hash[$o + 2]) << 8) | ord($hash[$o + 3]);
    return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT);
}

/** Accepts the current code and one step either side (phone clocks drift). Returns the matched step or null. */
function totp_verify(string $secret, string $code, ?int $lastStep = null): ?int
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return null;
    $now = intdiv(time(), 30);
    foreach ([0, -1, 1] as $d) {
        $step = $now + $d;
        if ($lastStep !== null && $step <= $lastStep) continue; // a code works only once
        if (hash_equals(totp_code($secret, $step), $code)) return $step;
    }
    return null;
}

function totp_uri(string $secret, string $account): string
{
    $host = (string)parse_url(site_url(), PHP_URL_HOST);
    return 'otpauth://totp/' . rawurlencode('Templato:' . $account . '@' . $host) . '?secret=' . $secret . '&issuer=Templato&algorithm=SHA1&digits=6&period=30';
}

/** 8 one-time recovery codes; only their hashes are stored */
function new_recovery_codes(): array
{
    $codes = [];
    for ($i = 0; $i < 8; $i++) $codes[] = strtolower(substr(base32_encode(random_bytes(5)), 0, 4) . '-' . substr(base32_encode(random_bytes(5)), 0, 4));
    return $codes;
}

function use_recovery_code(int $userId, string $typed): bool
{
    $stmt = db()->prepare('SELECT recovery_codes FROM users WHERE id = ?');
    $stmt->execute([$userId]);
    $hashes = json_decode((string)$stmt->fetchColumn(), true) ?: [];
    $typed = strtolower(preg_replace('/[^a-z0-9-]/i', '', $typed));
    foreach ($hashes as $i => $h) {
        if (password_verify($typed, $h)) {
            unset($hashes[$i]);
            db()->prepare('UPDATE users SET recovery_codes = ? WHERE id = ?')->execute([json_encode(array_values($hashes)), $userId]);
            return true;
        }
    }
    return false;
}

/* ---------------- Session limits ---------------- */

/** Ends idle or too-old sessions. Called on every admin request. */
function enforce_session_limits(): void
{
    if (empty($_SESSION['uid'])) return;
    $now = time();
    $started = $_SESSION['login_at'] ?? $now;
    $seen = $_SESSION['seen_at'] ?? $now;
    if ($now - $seen > SESSION_IDLE || $now - $started > SESSION_MAX) {
        $_SESSION = [];
        session_regenerate_id(true);
        flash('Xavfsizlik uchun sessiya tugadi. Qaytadan kiring.', 'err');
        return;
    }
    $_SESSION['seen_at'] = $now;
}

/** Finishes a login (after the password and, if enabled, the 2FA code) */
function complete_login(int $userId, string $next): never
{
    session_regenerate_id(true);
    unset($_SESSION['pending'], $_SESSION['csrf']);
    $_SESSION['uid'] = $userId;
    $_SESSION['login_at'] = $_SESSION['seen_at'] = time();
    db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]);
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$userId]);
    set_staff_cookie(true);
    log_activity('login');
    redirect($next);
}

/* ---------------- Screens ---------------- */

/** Second step of the login: the 6-digit code from the app, or a recovery code */
function admin_2fa(): never
{
    $p = $_SESSION['pending'] ?? null;
    if (!$p || time() - $p['t'] > 300) { unset($_SESSION['pending']); flash('Vaqt tugadi. Qaytadan kiring.', 'err'); redirect('/admin/login'); }
    $error = '';
    if (is_post()) {
        $stmt = db()->prepare('SELECT totp_secret, totp_last_step FROM users WHERE id = ? AND active = 1');
        $stmt->execute([$p['uid']]);
        $u = $stmt->fetch();
        $code = (string)($_POST['code'] ?? '');
        if (too_many_attempts()) {
            $error = 'Juda ko\'p urinish. 15 daqiqadan keyin qayta urinib ko\'ring.';
        } elseif ($u && ($step = totp_verify((string)$u['totp_secret'], $code, $u['totp_last_step'] !== null ? (int)$u['totp_last_step'] : null)) !== null) {
            db()->prepare('UPDATE users SET totp_last_step = ? WHERE id = ?')->execute([$step, $p['uid']]);
            complete_login((int)$p['uid'], $p['next']);
        } elseif ($u && strlen(preg_replace('/\D/', '', $code)) !== 6 && use_recovery_code((int)$p['uid'], $code)) {
            flash('Zaxira kod ishlatildi. Profilda yangi zaxira kodlar yarating.', 'err');
            complete_login((int)$p['uid'], $p['next']);
        } else {
            db()->prepare('INSERT INTO login_attempts (ip) VALUES (?)')->execute([client_ip()]);
            usleep(400000);
            $error = 'Kod noto\'g\'ri. Ilovadagi eng yangi kodni kiriting.';
        }
    }
    $form = '<form method="post" class="stack">' . csrf_field()
        . '<div class="field"><label class="lbl" for="code">Ilovadagi 6 xonali kod</label><input id="code" name="code" class="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="12" required autofocus placeholder="123 456"/>'
        . '<p class="help">Telefon yo\'qolgan bo\'lsa, zaxira kodlardan birini kiriting (masalan <code>abcd-efgh</code>).</p></div>'
        . '<button class="b primary lg" type="submit">Tasdiqlash</button><a class="back center-link" href="/admin/login">' . icon('arrow-left') . 'Orqaga</a></form>';
    send_admin(admin_page('Ikki bosqichli tekshiruv', auth_box('Ikki bosqichli tekshiruv', 'Authenticator ilovasini oching va Templato uchun kodni kiriting.', $form, $error), false));
}

/** Profile section: turn 2FA on (QR code + confirm), off, or regenerate recovery codes */
function admin_account_2fa(): never
{
    $me = admin_user();
    $row = db()->prepare('SELECT password_hash, totp_enabled, totp_secret, recovery_codes FROM users WHERE id = ?');
    $row->execute([$me['id']]);
    $u = $row->fetch();
    $enabled = (bool)$u['totp_enabled'];
    $error = '';
    $codes = null;

    if (is_post()) {
        $act = (string)($_POST['act'] ?? '');
        if ($act === 'enable' && !$enabled) {
            $secret = (string)($_SESSION['totp_setup'] ?? '');
            if ($secret !== '' && ($step = totp_verify($secret, (string)($_POST['code'] ?? ''))) !== null) {
                $codes = new_recovery_codes();
                db()->prepare('UPDATE users SET totp_secret = ?, totp_enabled = 1, totp_last_step = ?, recovery_codes = ? WHERE id = ?')
                    ->execute([$secret, $step, json_encode(array_map(fn($c) => password_hash($c, PASSWORD_DEFAULT), $codes)), $me['id']]);
                unset($_SESSION['totp_setup']);
                log_activity('2fa_on');
                $enabled = true;
            } else {
                $error = 'Kod noto\'g\'ri. Ilovaga hisob qo\'shilganini va telefon vaqti to\'g\'riligini tekshiring.';
            }
        } elseif ($act === 'disable' && $enabled) {
            if (!password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) $error = 'Parol noto\'g\'ri.';
            else {
                db()->prepare('UPDATE users SET totp_enabled = 0, totp_secret = NULL, totp_last_step = NULL, recovery_codes = NULL WHERE id = ?')->execute([$me['id']]);
                log_activity('2fa_off');
                flash('Ikki bosqichli tekshiruv o\'chirildi.');
                redirect('/admin/account/2fa');
            }
        } elseif ($act === 'codes' && $enabled) {
            if (!password_verify((string)($_POST['password'] ?? ''), $u['password_hash'])) $error = 'Parol noto\'g\'ri.';
            else {
                $codes = new_recovery_codes();
                db()->prepare('UPDATE users SET recovery_codes = ? WHERE id = ?')->execute([json_encode(array_map(fn($c) => password_hash($c, PASSWORD_DEFAULT), $codes)), $me['id']]);
                log_activity('2fa_codes');
            }
        }
    }

    $body = back_link('/admin/account', 'Profil') . page_head('Ikki bosqichli tekshiruv (2FA)', '', 'Parolga qo\'shimcha ravishda telefoningizdagi ilova kodini so\'raydi. Parol o\'g\'irlansa ham, kodsiz hech kim kira olmaydi.');
    if ($error) $body .= '<div class="alert err">' . icon('circle-alert') . e($error) . '</div>';

    if ($codes) {
        $list = implode('', array_map(fn($c) => '<li><code>' . e($c) . '</code></li>', $codes));
        $body .= '<section class="card form-card narrow-form"><h2>' . icon('check') . ' Zaxira kodlar</h2>'
            . '<p>Bu kodlarni hozir yozib oling yoki saqlang. Telefon yo\'qolsa, har biri bir marta kirish uchun ishlaydi. <b>Ular boshqa ko\'rsatilmaydi.</b></p>'
            . '<ol class="rcodes">' . $list . '</ol><div class="row-end"><button class="b ghost" type="button" data-copy-codes>' . icon('copy') . 'Nusxalash</button><a class="b primary" href="/admin/account/2fa">Saqladim</a></div></section>';
        send_admin(admin_page('2FA', $body));
    }

    if (!$enabled) {
        $_SESSION['totp_setup'] ??= totp_new_secret();
        $secret = $_SESSION['totp_setup'];
        $uri = totp_uri($secret, $me['username']);
        $body .= '<section class="card form-card narrow-form"><ol class="steps2fa">'
            . '<li><b>Ilovani o\'rnating.</b> Telefoningizga Google Authenticator, Microsoft Authenticator yoki 2FAS ilovasini o\'rnating.</li>'
            . '<li><b>QR kodni skanerlang.</b> Ilovada "+" ni bosib, quyidagi kodni skanerlang.<div class="qr-wrap"><div class="qr" data-qr="' . e($uri) . '" role="img" aria-label="2FA QR kodi"></div>'
            . '<div><p class="help">Skanerlab bo\'lmasa, bu kalitni qo\'lda kiriting:</p><code class="secret">' . e(trim(chunk_split($secret, 4, ' '))) . '</code></div></div></li>'
            . '<li><b>Kodni kiriting.</b> Ilovada paydo bo\'lgan 6 xonali kodni yozing.'
            . '<form method="post" class="row-form mt-s">' . csrf_field() . '<input type="hidden" name="act" value="enable"/><div class="field"><input name="code" class="otp" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required placeholder="123 456"/></div><button class="b primary" type="submit">' . icon('check') . 'Yoqish</button></form></li>'
            . '</ol></section><script src="' . e(asset('/assets/qrcode.js')) . '" defer></script>';
    } else {
        $left = count(json_decode((string)$u['recovery_codes'], true) ?: []);
        $body .= '<section class="card form-card narrow-form"><div class="sa-ok">' . icon('check') . '<span><b>Yoqilgan.</b> Har kirishda ilova kodi so\'raladi. Zaxira kodlar qoldi: ' . $left . ' ta.</span></div>'
            . '<form method="post" class="row-form">' . csrf_field() . '<input type="hidden" name="act" value="codes"/><div class="field"><label class="lbl" for="p1">Parolingiz</label><input id="p1" type="password" name="password" autocomplete="current-password" required/></div><button class="b ghost" type="submit">' . icon('refresh-cw') . 'Yangi zaxira kodlar</button></form>'
            . '<form method="post" class="row-form" data-confirm="2FA ni o\'chirsangiz, hisob faqat parol bilan himoyalanadi. Davom etasizmi?">' . csrf_field() . '<input type="hidden" name="act" value="disable"/><div class="field"><label class="lbl" for="p2">Parolingiz</label><input id="p2" type="password" name="password" autocomplete="current-password" required/></div><button class="b danger" type="submit">O\'chirish</button></form></section>';
    }
    send_admin(admin_page('2FA', $body));
}

/** Admin: switch off 2FA for a user who lost the phone */
function admin_user_reset_2fa(int $id): never
{
    if (is_post()) {
        db()->prepare('UPDATE users SET totp_enabled = 0, totp_secret = NULL, totp_last_step = NULL, recovery_codes = NULL WHERE id = ?')->execute([$id]);
        log_activity('2fa_reset', '#' . $id);
        flash('Foydalanuvchining 2FA si o\'chirildi. U keyingi kirishda faqat parol bilan kiradi va qayta yoqishi mumkin.');
    }
    redirect('/admin/users/' . $id);
}
