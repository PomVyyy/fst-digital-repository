<?php
/**
 * OAuth 2.0 Callback Handler (Google, Microsoft / Outlook, Yahoo)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/oauth.php';

$provider = strtolower(trim((string)($_GET['provider'] ?? ($_SESSION['oauth_provider'] ?? ''))));
$mode = ($_SESSION['oauth_mode'] ?? 'login') === 'register' ? 'register' : 'login';
$next = (string)($_SESSION['oauth_next'] ?? 'index.php');
if ($next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = 'index.php';
}
$backPage = $mode === 'register' ? 'register.php' : 'login.php';

$expectedState = (string)($_SESSION['oauth_state'] ?? '');
$expectedProvider = (string)($_SESSION['oauth_provider'] ?? '');
unset($_SESSION['oauth_state'], $_SESSION['oauth_provider'], $_SESSION['oauth_mode'], $_SESSION['oauth_next']);

if (!empty($_GET['error'])) {
    setFlash('warning', currentLang() === 'en'
        ? 'Sign-in was cancelled or denied by the provider.'
        : 'Proses masuk dibatalkan atau ditolak oleh penyedia akun.');
    redirect($backPage);
}

$state = (string)($_GET['state'] ?? '');
$code = (string)($_GET['code'] ?? '');

if ($provider === '' || $provider !== $expectedProvider || $expectedState === '' || $state === '' || !hash_equals($expectedState, $state) || $code === '') {
    setFlash('error', currentLang() === 'en' ? 'Invalid OAuth security state. Please try again.' : 'Sesi verifikasi OAuth tidak valid. Silakan coba lagi.');
    redirect($backPage);
}

$profile = exchangeOAuthCodeForProfile($provider, $code);
if (!$profile['ok']) {
    setFlash('error', $profile['error']);
    redirect($backPage);
}

$email = $profile['email'];
$fullName = $profile['name'];
$subject = $profile['subject'];

if (!$profile['verified']) {
    setFlash('error', currentLang() === 'en'
        ? 'Your provider email address is not verified.'
        : 'Alamat email pada akun provider Anda belum terverifikasi.');
    redirect($backPage);
}

$emailCheck = validateEmailEligibility($email, true);
if (!$emailCheck['ok']) {
    setFlash('error', $emailCheck['error']);
    redirect($backPage);
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT id, full_name, email, nim_nidn, role, is_active, email_verified_at, oauth_provider FROM users WHERE email = ? LIMIT 1');
$stmt->execute([$email]);
$user = $stmt->fetch();
$now = date('Y-m-d H:i:s');
$isNewUser = false;

if ($user) {
    if ((int)$user['is_active'] !== 1) {
        setFlash('error', t('msg_account_disabled'));
        redirect('login.php');
    }

    $upd = $pdo->prepare(
        'UPDATE users
         SET email_verified_at = COALESCE(email_verified_at, ?),
             oauth_provider = COALESCE(oauth_provider, ?),
             oauth_subject = COALESCE(oauth_subject, ?)
         WHERE id = ?'
    );
    $upd->execute([$now, $provider, $subject !== '' ? $subject : null, (int)$user['id']]);
    $userId = (int)$user['id'];
    $displayName = (string)$user['full_name'];
    $needsNim = empty($user['nim_nidn']);
} else {
    $isNewUser = true;
    $randomPasswordHash = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT);
    $ins = $pdo->prepare(
        'INSERT INTO users (full_name, email, nim_nidn, password_hash, has_password, role, is_active, email_verified_at, verification_token, oauth_provider, oauth_subject, created_at)
         VALUES (?, ?, NULL, ?, 0, ?, 1, ?, NULL, ?, ?, ?)'
    );
    $ins->execute([
        $fullName,
        $email,
        $randomPasswordHash,
        'user',
        $now,
        $provider,
        $subject !== '' ? $subject : null,
        $now,
    ]);
    $userId = (int)$pdo->lastInsertId();
    $displayName = $fullName;
    $needsNim = true;
}

session_regenerate_id(true);
$_SESSION['user_id'] = $userId;
if ($isNewUser && $needsNim) {
    setFlash('success', t('msg_oauth_welcome_profile', ['name' => $displayName]));
    redirect('profile.php');
}
setFlash('success', t('msg_login_success', ['name' => $displayName]));
redirect($next);
