<?php
/**
 * User Profile Management (Update Name, NIM/NIDN, Study Program & Password)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = requireLogin();
$pdo = getDB();
$lang = currentLang();
$studyPrograms = getStudyPrograms();

$profileErrors = [];
$passwordErrors = [];

$formProfile = [
    'full_name' => (string)$user['full_name'],
    'nim_nidn' => (string)($user['nim_nidn'] ?? ''),
    'study_program_id' => (int)($user['study_program_id'] ?? 0),
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('profile.php');
    $action = (string)($_POST['action'] ?? '');

    if ($action === 'update_profile') {
        $formProfile['full_name'] = trim((string)($_POST['full_name'] ?? ''));
        $formProfile['nim_nidn'] = trim((string)($_POST['nim_nidn'] ?? ''));
        $formProfile['study_program_id'] = (int)($_POST['study_program_id'] ?? 0);

        if (mb_strlen($formProfile['full_name']) < 3) {
            $profileErrors[] = $lang === 'en' ? 'Full name must be at least 3 characters.' : 'Nama lengkap minimal 3 karakter.';
        }
        if ($formProfile['nim_nidn'] !== '' && (mb_strlen($formProfile['nim_nidn']) > 40 || !preg_match('/^[A-Za-z0-9.\-\/\s]+$/', $formProfile['nim_nidn']))) {
            $profileErrors[] = $lang === 'en'
                ? 'Student/Lecturer ID (NIM/NIDN) may only contain letters, numbers, spaces, dots, hyphens, or slashes (max 40 chars).'
                : 'NIM / NIDN hanya boleh berisi huruf, angka, spasi, titik, tanda hubung, atau garis miring (maks 40 karakter).';
        }
        if ($formProfile['study_program_id'] > 0) {
            $prodiChk = $pdo->prepare('SELECT id FROM study_programs WHERE id = ? LIMIT 1');
            $prodiChk->execute([$formProfile['study_program_id']]);
            if (!$prodiChk->fetch()) {
                $profileErrors[] = $lang === 'en' ? 'Selected study program is invalid.' : 'Program studi yang dipilih tidak valid.';
            }
        }

        if (empty($profileErrors)) {
            $stmt = $pdo->prepare('UPDATE users SET full_name = ?, nim_nidn = ?, study_program_id = ? WHERE id = ?');
            $stmt->execute([
                $formProfile['full_name'],
                $formProfile['nim_nidn'] !== '' ? $formProfile['nim_nidn'] : null,
                $formProfile['study_program_id'] > 0 ? $formProfile['study_program_id'] : null,
                (int)$user['id'],
            ]);
            setFlash('success', t('msg_profile_updated'));
            redirect('profile.php');
        }
    } elseif ($action === 'update_password') {
        $hasPassword = (int)($user['has_password'] ?? 1) === 1;
        $currentPassword = (string)($_POST['current_password'] ?? '');
        $newPassword = (string)($_POST['new_password'] ?? '');
        $confirmPassword = (string)($_POST['confirm_password'] ?? '');

        if ($hasPassword) {
            $pwStmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = ? LIMIT 1');
            $pwStmt->execute([(int)$user['id']]);
            $currentHash = (string)$pwStmt->fetchColumn();

            if ($currentPassword === '' || !password_verify($currentPassword, $currentHash)) {
                $passwordErrors[] = $lang === 'en' ? 'Current password is incorrect.' : 'Kata sandi saat ini tidak sesuai.';
            }
        }

        if (strlen($newPassword) < 6) {
            $passwordErrors[] = $lang === 'en' ? 'New password must be at least 6 characters.' : 'Kata sandi baru minimal 6 karakter.';
        }
        if ($newPassword !== $confirmPassword) {
            $passwordErrors[] = $lang === 'en' ? 'New password confirmation does not match.' : 'Konfirmasi kata sandi baru tidak cocok.';
        }

        if (empty($passwordErrors)) {
            $upd = $pdo->prepare('UPDATE users SET password_hash = ?, has_password = 1 WHERE id = ?');
            $upd->execute([password_hash($newPassword, PASSWORD_BCRYPT), (int)$user['id']]);
            setFlash('success', t('msg_password_updated'));
            redirect('profile.php');
        }
    }
}

// Fetch quick user activity counts
$docCountStmt = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE user_id = ?');
$docCountStmt->execute([(int)$user['id']]);
$uploadedCount = (int)$docCountStmt->fetchColumn();

$bmCountStmt = $pdo->prepare('SELECT COUNT(*) FROM bookmarks WHERE user_id = ?');
$bmCountStmt->execute([(int)$user['id']]);
$bookmarkCount = (int)$bmCountStmt->fetchColumn();

$revCountStmt = $pdo->prepare('SELECT COUNT(*) FROM ratings_comments WHERE user_id = ?');
$revCountStmt->execute([(int)$user['id']]);
$reviewCount = (int)$revCountStmt->fetchColumn();

$hasPassword = (int)($user['has_password'] ?? 1) === 1;
$authLabel = !empty($user['oauth_provider'])
    ? ucfirst((string)$user['oauth_provider']) . ($hasPassword ? ' + Password' : ' OAuth')
    : 'Email & Password';

$pageTitle = t('profile_title');
$activePage = 'profile';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1><?= e(t('profile_title')) ?></h1>
            <p><?= e(t('profile_subtitle')) ?></p>
        </div>
    </div>

    <?php if (empty($user['nim_nidn'])): ?>
        <div class="alert alert-warning" style="margin-bottom:20px;">
            <span><?= e(t('profile_nim_reminder')) ?></span>
        </div>
    <?php endif; ?>

    <!-- Account Summary Card -->
    <div class="card profile-summary-card" style="margin-bottom:24px;">
        <div class="profile-identity">
            <div class="profile-avatar-lg"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></div>
            <div>
                <h2 style="margin:0 0 4px;color:var(--navy);font-size:1.25rem;"><?= e($user['full_name']) ?></h2>
                <div style="color:var(--text-muted);font-size:0.9rem;margin-bottom:8px;"><?= e($user['email']) ?></div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;">
                    <span class="badge <?= $user['role'] === 'admin' ? 'badge-jurnal' : 'badge-prodi' ?>">
                        <?= e($user['role'] === 'admin' ? t('role_admin') : t('role_user')) ?>
                    </span>
                    <span class="badge badge-penelitian"><?= e($authLabel) ?></span>
                    <span class="badge badge-default"><?= e(t('joined_at')) ?>: <?= e(formatDate((string)$user['created_at'])) ?></span>
                </div>
            </div>
        </div>
        <div class="profile-mini-stats">
            <a href="index.php" class="mini-stat-box">
                <strong><?= $uploadedCount ?></strong>
                <span><?= e(t('profile_stat_uploads')) ?></span>
            </a>
            <a href="bookmarks.php" class="mini-stat-box">
                <strong><?= $bookmarkCount ?></strong>
                <span><?= e(t('nav_bookmarks')) ?></span>
            </a>
            <div class="mini-stat-box">
                <strong><?= $reviewCount ?></strong>
                <span><?= e(t('profile_stat_reviews')) ?></span>
            </div>
        </div>
    </div>

    <div class="profile-grid">
        <!-- Form 1: Profile & NIM -->
        <div class="card">
            <h2 style="margin:0 0 6px;color:var(--navy);font-size:1.15rem;"><?= e(t('profile_info_heading')) ?></h2>
            <p style="margin:0 0 18px;color:var(--text-muted);font-size:0.88rem;"><?= e(t('profile_info_desc')) ?></p>

            <?php if (!empty($profileErrors)): ?>
                <div class="alert alert-error" style="margin-bottom:16px;flex-direction:column;align-items:flex-start;">
                    <?php foreach ($profileErrors as $err): ?>
                        <div>&bull; <?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="profile.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_profile">

                <div class="form-group">
                    <label for="full_name"><?= e(t('full_name')) ?> *</label>
                    <input type="text" id="full_name" name="full_name" class="form-control" value="<?= e($formProfile['full_name']) ?>" minlength="3" required>
                </div>

                <div class="form-group">
                    <label for="profile_email"><?= e(t('email')) ?></label>
                    <input type="email" id="profile_email" class="form-control" value="<?= e($user['email']) ?>" disabled>
                    <small style="display:block;margin-top:4px;color:var(--text-muted);font-size:0.8rem;"><?= e(t('profile_email_locked')) ?></small>
                </div>

                <div class="form-group">
                    <label for="nim_nidn"><?= e(t('nim_nidn_profile')) ?></label>
                    <input type="text" id="nim_nidn" name="nim_nidn" class="form-control" value="<?= e($formProfile['nim_nidn']) ?>" maxlength="40" placeholder="<?= e($lang === 'en' ? 'e.g. 11230910000001' : 'Contoh: 11230910000001') ?>">
                </div>

                <div class="form-group">
                    <label for="study_program_id"><?= e(t('doc_prodi_label')) ?></label>
                    <select id="study_program_id" name="study_program_id" class="form-control">
                        <option value="0">-- <?= e($lang === 'en' ? 'Select Study Program (Optional)' : 'Pilih Program Studi (Opsional)') ?> --</option>
                        <?php foreach ($studyPrograms as $prodi): ?>
                            <option value="<?= (int)$prodi['id'] ?>" <?= $formProfile['study_program_id'] === (int)$prodi['id'] ? 'selected' : '' ?>>
                                <?= e($prodi['code'] . ' — ' . ($lang === 'en' ? $prodi['name_en'] : $prodi['name_id'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary"><?= e(t('save_profile_btn')) ?></button>
            </form>
        </div>

        <!-- Form 2: Change / Set Password -->
        <div class="card">
            <h2 style="margin:0 0 6px;color:var(--navy);font-size:1.15rem;">
                <?= e($hasPassword ? t('password_change_heading') : t('password_create_heading')) ?>
            </h2>
            <p style="margin:0 0 18px;color:var(--text-muted);font-size:0.88rem;">
                <?= e($hasPassword ? t('password_change_desc') : t('password_create_desc')) ?>
            </p>

            <?php if (!empty($passwordErrors)): ?>
                <div class="alert alert-error" style="margin-bottom:16px;flex-direction:column;align-items:flex-start;">
                    <?php foreach ($passwordErrors as $err): ?>
                        <div>&bull; <?= e($err) ?></div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <form method="post" action="profile.php">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="update_password">

                <?php if ($hasPassword): ?>
                    <div class="form-group">
                        <label for="current_password"><?= e(t('current_password')) ?> *</label>
                        <input type="password" id="current_password" name="current_password" class="form-control" required>
                    </div>
                <?php endif; ?>

                <div class="form-group">
                    <label for="new_password"><?= e(t('new_password')) ?> *</label>
                    <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" required>
                </div>

                <div class="form-group">
                    <label for="confirm_password"><?= e(t('confirm_new_password')) ?> *</label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <?= e($hasPassword ? t('save_password_btn') : t('create_password_btn')) ?>
                </button>
            </form>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
