<?php
/**
 * Administrator Panel: Manage User Roles, All Documents, and FST Study Programs
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$admin = requireAdmin();
$pdo = getDB();

$tab = (string)($_GET['tab'] ?? 'users');
if (!in_array($tab, ['users', 'documents', 'prodi'], true)) {
    $tab = 'users';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = (string)($_POST['action'] ?? '');
    requireValidCsrf('admin.php?tab=' . $tab);

    if ($action === 'toggle_role') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId === (int)$admin['id']) {
            setFlash('warning', currentLang() === 'en' ? 'You cannot change your own role.' : 'Anda tidak dapat mengubah peran akun sendiri.');
        } else {
            $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $u = $stmt->fetch();
            if ($u) {
                $newRole = $u['role'] === 'admin' ? 'user' : 'admin';
                $pdo->prepare('UPDATE users SET role = ? WHERE id = ?')->execute([$newRole, $targetId]);
                setFlash('success', t('msg_user_updated'));
            }
        }
        redirect('admin.php?tab=users');
    }

    if ($action === 'toggle_status') {
        $targetId = (int)($_POST['user_id'] ?? 0);
        if ($targetId === (int)$admin['id']) {
            setFlash('warning', currentLang() === 'en' ? 'You cannot deactivate your own account.' : 'Anda tidak dapat menonaktifkan akun sendiri.');
        } else {
            $stmt = $pdo->prepare('SELECT is_active FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$targetId]);
            $u = $stmt->fetch();
            if ($u) {
                $newStatus = (int)$u['is_active'] === 1 ? 0 : 1;
                $pdo->prepare('UPDATE users SET is_active = ? WHERE id = ?')->execute([$newStatus, $targetId]);
                setFlash('success', t('msg_user_updated'));
            }
        }
        redirect('admin.php?tab=users');
    }

    if ($action === 'add_prodi') {
        $code = strtoupper(trim((string)($_POST['code'] ?? '')));
        $nameId = trim((string)($_POST['name_id'] ?? ''));
        $nameEn = trim((string)($_POST['name_en'] ?? ''));
        if ($code === '' || $nameId === '' || $nameEn === '') {
            setFlash('error', currentLang() === 'en' ? 'All study program fields are required.' : 'Semua kolom program studi wajib diisi.');
        } else {
            $chk = $pdo->prepare('SELECT id FROM study_programs WHERE code = ? LIMIT 1');
            $chk->execute([$code]);
            if ($chk->fetch()) {
                setFlash('error', currentLang() === 'en' ? 'Study program code already exists.' : 'Kode program studi sudah ada.');
            } else {
                $pdo->prepare('INSERT INTO study_programs (code, name_id, name_en) VALUES (?, ?, ?)')->execute([$code, $nameId, $nameEn]);
                setFlash('success', t('msg_prodi_added'));
            }
        }
        redirect('admin.php?tab=prodi');
    }
}

$users = $pdo->query(
    'SELECT u.*, COUNT(d.id) AS doc_count
     FROM users u
     LEFT JOIN documents d ON d.user_id = u.id
     GROUP BY u.id
     ORDER BY u.id ASC'
)->fetchAll();

$documents = $pdo->query(
    'SELECT d.*, u.full_name AS uploader_name, sp.code AS prodi_code, sp.name_id AS prodi_name_id, sp.name_en AS prodi_name_en
     FROM documents d
     JOIN users u ON d.user_id = u.id
     JOIN study_programs sp ON d.study_program_id = sp.id
     ORDER BY d.created_at DESC'
)->fetchAll();

$studyPrograms = $pdo->query(
    'SELECT sp.*, COUNT(d.id) AS doc_count
     FROM study_programs sp
     LEFT JOIN documents d ON d.study_program_id = sp.id
     GROUP BY sp.id
     ORDER BY sp.name_id ASC'
)->fetchAll();

$pageTitle = t('nav_admin');
$activePage = 'admin';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1><?= e(t('admin_title')) ?></h1>
            <p><?= e(t('admin_subtitle')) ?></p>
        </div>
    </div>

    <div class="tabs">
        <a href="admin.php?tab=users" class="tab-link <?= $tab === 'users' ? 'active' : '' ?>"><?= e(t('tab_users')) ?> (<?= count($users) ?>)</a>
        <a href="admin.php?tab=documents" class="tab-link <?= $tab === 'documents' ? 'active' : '' ?>"><?= e(t('tab_documents')) ?> (<?= count($documents) ?>)</a>
        <a href="admin.php?tab=prodi" class="tab-link <?= $tab === 'prodi' ? 'active' : '' ?>"><?= e(t('tab_prodi')) ?> (<?= count($studyPrograms) ?>)</a>
    </div>

    <?php if ($tab === 'users'): ?>
        <div class="card table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th><?= e(t('full_name')) ?></th>
                        <th><?= e(t('email')) ?></th>
                        <th>NIM / NIDN</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th><?= e(t('total_documents')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <tr>
                            <td>#<?= (int)$u['id'] ?></td>
                            <td><strong><?= e($u['full_name']) ?></strong></td>
                            <td><?= e($u['email']) ?></td>
                            <td><?= e($u['nim_nidn'] ?: '-') ?></td>
                            <td>
                                <span class="badge <?= $u['role'] === 'admin' ? 'badge-jurnal' : 'badge-prodi' ?>">
                                    <?= e($u['role'] === 'admin' ? t('role_admin') : t('role_user')) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge <?= (int)$u['is_active'] === 1 ? 'badge-penelitian' : 'badge-laporan' ?>">
                                    <?= e((int)$u['is_active'] === 1 ? t('status_active') : t('status_inactive')) ?>
                                </span>
                            </td>
                            <td><?= (int)$u['doc_count'] ?></td>
                            <td>
                                <?php if ((int)$u['id'] !== (int)$admin['id']): ?>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <form method="post" action="admin.php?tab=users" class="inline-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_role">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-outline-dark btn-sm"><?= e(t('toggle_role')) ?></button>
                                        </form>
                                        <form method="post" action="admin.php?tab=users" class="inline-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
                                            <button type="submit" class="btn btn-outline-dark btn-sm"><?= e(t('toggle_status')) ?></button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <small style="color:var(--text-muted);">(You)</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'documents'): ?>
        <div class="card table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= e(t('doc_title_label')) ?></th>
                        <th><?= e(t('category')) ?></th>
                        <th><?= e(t('study_program')) ?></th>
                        <th><?= e(t('uploaded_by')) ?></th>
                        <th><?= e(t('downloads')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $doc): ?>
                        <tr>
                            <td>
                                <a href="document.php?id=<?= (int)$doc['id'] ?>"><strong><?= e($doc['title']) ?></strong></a><br>
                                <small style="color:var(--text-muted);"><?= e($doc['author']) ?> (<?= (int)$doc['publication_year'] ?>)</small>
                            </td>
                            <td><span class="badge <?= e(categoryBadgeClass($doc['category'])) ?>"><?= e(categoryLabel($doc['category'])) ?></span></td>
                            <td><?= e(currentLang() === 'en' ? $doc['prodi_name_en'] : $doc['prodi_name_id']) ?></td>
                            <td><?= e($doc['uploader_name']) ?></td>
                            <td><?= (int)$doc['download_count'] ?></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <a href="edit.php?id=<?= (int)$doc['id'] ?>" class="btn btn-outline-dark btn-sm"><?= e(t('edit_doc')) ?></a>
                                    <form method="post" action="delete.php" class="inline-form" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id" value="<?= (int)$doc['id'] ?>">
                                        <input type="hidden" name="return_to" value="admin">
                                        <button type="submit" class="btn btn-danger btn-sm"><?= e(t('delete_comment')) ?></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php else: ?>
        <div class="chart-grid">
            <div class="card table-wrap">
                <h2 style="margin:0 0 12px;font-size:1.1rem;color:var(--navy);"><?= e(t('tab_prodi')) ?></h2>
                <table class="data-table">
                    <thead>
                        <tr>
                            <th><?= e(t('prodi_code')) ?></th>
                            <th><?= e(t('prodi_name_id')) ?></th>
                            <th><?= e(t('prodi_name_en')) ?></th>
                            <th><?= e(t('total_documents')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($studyPrograms as $sp): ?>
                            <tr>
                                <td><strong><?= e($sp['code']) ?></strong></td>
                                <td><?= e($sp['name_id']) ?></td>
                                <td><?= e($sp['name_en']) ?></td>
                                <td><?= (int)$sp['doc_count'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <h2 style="margin:0 0 14px;font-size:1.1rem;color:var(--navy);"><?= e(t('add_prodi')) ?></h2>
                <form method="post" action="admin.php?tab=prodi">
                    <?= csrfField() ?>
                    <input type="hidden" name="action" value="add_prodi">
                    <div class="form-group">
                        <label for="code"><?= e(t('prodi_code')) ?> *</label>
                        <input type="text" id="code" name="code" class="form-control" maxlength="20" placeholder="e.g. TE" required>
                    </div>
                    <div class="form-group">
                        <label for="name_id"><?= e(t('prodi_name_id')) ?> *</label>
                        <input type="text" id="name_id" name="name_id" class="form-control" placeholder="e.g. Teknik Elektro" required>
                    </div>
                    <div class="form-group">
                        <label for="name_en"><?= e(t('prodi_name_en')) ?> *</label>
                        <input type="text" id="name_en" name="name_en" class="form-control" placeholder="e.g. Electrical Engineering" required>
                    </div>
                    <button type="submit" class="btn btn-primary"><?= e(t('add_prodi')) ?></button>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
