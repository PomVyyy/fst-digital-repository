<?php
/**
 * User & Admin Login Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/oauth.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$email = '';
$next = $_GET['next'] ?? ($_POST['next'] ?? 'index.php');
// Only allow safe relative redirects
if (!is_string($next) || $next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = 'index.php';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('login.php');

    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = t('msg_login_failed');
    } else {
        $emailCheck = validateEmailEligibility($email, true);
        if (!$emailCheck['ok']) {
            $error = $emailCheck['error'];
        } else {
            $stmt = getDB()->prepare('SELECT id, full_name, email, password_hash, has_password, role, is_active, email_verified_at FROM users WHERE email = ? LIMIT 1');
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && (int)($user['has_password'] ?? 1) === 0) {
                $error = t('msg_oauth_no_password');
            } elseif (!$user || !password_verify($password, $user['password_hash'])) {
                $error = t('msg_login_failed');
            } elseif ((int)$user['is_active'] !== 1) {
                $error = t('msg_account_disabled');
            } elseif (isEmailVerificationEnabled() && !$emailCheck['is_demo'] && empty($user['email_verified_at'])) {
                $error = t('msg_email_not_verified');
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                setFlash('success', t('msg_login_success', ['name' => $user['full_name']]));
                redirect($next);
            }
        }
    }
}

$pageTitle = t('nav_login');
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="card auth-card">
        <h1 style="margin:0 0 6px;color:var(--navy);"><?= e(t('login_title')) ?></h1>
        <p style="margin:0 0 20px;color:var(--text-muted);font-size:0.9rem;"><?= e(t('login_subtitle')) ?></p>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" style="margin-bottom:16px;"><?= e($error) ?></div>
        <?php endif; ?>

        <?= renderOAuthButtons('login', $next) ?>

        <form method="post" action="login.php">
            <?= csrfField() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">

            <div class="form-group">
                <label for="email"><?= e(t('email')) ?></label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" required autofocus>
            </div>

            <div class="form-group">
                <label for="password"><?= e(t('password')) ?></label>
                <input type="password" id="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;"><?= e(t('nav_login')) ?></button>
        </form>

        <p style="margin:16px 0 0;font-size:0.9rem;text-align:center;">
            <?= e(t('no_account')) ?> <a href="register.php"><strong><?= e(t('nav_register')) ?></strong></a>
        </p>

        <div class="demo-box">
            <strong><?= e(t('demo_accounts')) ?></strong><br>
            Admin (Demo): <code>admin@fst.ac.id</code> / <code>admin123</code><br>
            Dosen (Demo): <code>dosen@fst.ac.id</code> / <code>user123</code>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
