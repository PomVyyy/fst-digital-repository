<?php
/**
 * User Registration Page
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/oauth.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$errors = [];
$fullName = '';
$email = '';
$nimNidn = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('register.php');

    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $nimNidn = trim((string)($_POST['nim_nidn'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($fullName) < 3) {
        $errors[] = currentLang() === 'en' ? 'Full name must be at least 3 characters.' : 'Nama lengkap minimal 3 karakter.';
    }
    $emailCheck = validateEmailEligibility($email, true);
    if (!$emailCheck['ok']) {
        $errors[] = $emailCheck['error'];
    } elseif ($emailCheck['is_demo']) {
        $errors[] = currentLang() === 'en' ? 'Demo accounts cannot be registered again.' : 'Akun demo sudah tersedia dan tidak perlu didaftarkan ulang.';
    }
    if (strlen($password) < 6) {
        $errors[] = currentLang() === 'en' ? 'Password must be at least 6 characters.' : 'Kata sandi minimal 6 karakter.';
    }
    if ($password !== $confirm) {
        $errors[] = currentLang() === 'en' ? 'Passwords do not match.' : 'Konfirmasi kata sandi tidak cocok.';
    }

    if (empty($errors)) {
        $pdo = getDB();
        $chk = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $chk->execute([$email]);
        if ($chk->fetch()) {
            $errors[] = currentLang() === 'en' ? 'This email is already registered.' : 'Email ini sudah terdaftar.';
        } else {
            $now = date('Y-m-d H:i:s');
            $needVerify = isEmailVerificationEnabled();
            $token = $needVerify ? bin2hex(random_bytes(24)) : null;

            if ($needVerify && !sendVerificationEmail($email, $fullName, (string)$token)) {
                $errors[] = currentLang() === 'en'
                    ? 'Failed to send verification email. Please verify your email address or try again later.'
                    : 'Gagal mengirim email verifikasi. Pastikan alamat email aktif dan coba lagi.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO users (full_name, email, nim_nidn, password_hash, role, is_active, email_verified_at, verification_token, created_at)
                     VALUES (?, ?, ?, ?, ?, 1, ?, ?, ?)'
                );
                $stmt->execute([
                    $fullName,
                    $email,
                    $nimNidn !== '' ? $nimNidn : null,
                    password_hash($password, PASSWORD_BCRYPT),
                    'user',
                    $needVerify ? null : $now,
                    $token,
                    $now,
                ]);
                setFlash('success', $needVerify ? t('msg_register_verify') : t('msg_register_success'));
                redirect('login.php');
            }
        }
    }
}

$pageTitle = t('nav_register');
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="card auth-card">
        <h1 style="margin:0 0 6px;color:var(--navy);"><?= e(t('register_title')) ?></h1>
        <p style="margin:0 0 20px;color:var(--text-muted);font-size:0.9rem;"><?= e(t('register_subtitle')) ?></p>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" style="margin-bottom:16px;flex-direction:column;align-items:flex-start;">
                <?php foreach ($errors as $err): ?>
                    <div>&bull; <?= e($err) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?= renderOAuthButtons('register') ?>

        <form method="post" action="register.php">
            <?= csrfField() ?>

            <div class="form-group">
                <label for="full_name"><?= e(t('full_name')) ?> *</label>
                <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($fullName) ?>" required>
            </div>

            <div class="form-group">
                <label for="email"><?= e(t('email')) ?> *</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="email" id="email" name="email" class="form-control" value="<?= e($email) ?>" placeholder="nama@mhs.uinjkt.ac.id / nama@gmail.com" required>
                    <button type="button" id="checkEmailBtn" class="btn btn-outline-dark btn-sm" style="white-space:nowrap;"><?= e(t('check_email_btn')) ?></button>
                </div>
                <small style="display:block;margin-top:4px;color:var(--text-muted);font-size:0.8rem;"><?= e(t('email_allowed_hint')) ?></small>
                <div id="emailStatusMsg" style="margin-top:6px;font-size:0.85rem;display:none;"></div>
            </div>

            <div class="form-group">
                <label for="nim_nidn"><?= e(t('nim_nidn')) ?></label>
                <input type="text" id="nim_nidn" name="nim_nidn" class="form-control" value="<?= e($nimNidn) ?>">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="password"><?= e(t('password')) ?> *</label>
                    <input type="password" id="password" name="password" class="form-control" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="confirm_password"><?= e(t('confirm_password')) ?> *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary" style="width:100%;"><?= e(t('nav_register')) ?></button>
        </form>

        <p style="margin:16px 0 0;font-size:0.9rem;text-align:center;">
            <?= e(t('have_account')) ?> <a href="login.php"><strong><?= e(t('nav_login')) ?></strong></a>
        </p>
    </div>
</div>

<script>
(function () {
    const emailInput = document.getElementById('email');
    const checkBtn = document.getElementById('checkEmailBtn');
    const statusBox = document.getElementById('emailStatusMsg');
    if (!emailInput || !checkBtn || !statusBox) return;

    async function verifyEmailLive() {
        const val = emailInput.value.trim();
        if (!val) {
            statusBox.style.display = 'none';
            return;
        }
        statusBox.style.display = 'block';
        statusBox.style.color = 'var(--text-muted)';
        statusBox.textContent = <?= json_encode(currentLang() === 'en' ? 'Checking email & mail server...' : 'Memeriksa domain & keaktifan server email...') ?>;

        try {
            const res = await fetch('check_email.php?email=' + encodeURIComponent(val));
            const data = await res.json();
            statusBox.style.color = data.ok ? '#15803d' : '#b91c1c';
            statusBox.textContent = (data.ok ? '✓ ' : '✗ ') + data.message;
        } catch (err) {
            statusBox.style.display = 'none';
        }
    }

    checkBtn.addEventListener('click', verifyEmailLive);
    emailInput.addEventListener('blur', verifyEmailLive);
})();
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
