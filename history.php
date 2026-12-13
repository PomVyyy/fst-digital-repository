<?php
/**
 * User's Reading & Access History
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = requireLogin();
$pdo = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'clear') {
    requireValidCsrf('history.php');
    $pdo->prepare('DELETE FROM reading_history WHERE user_id = ?')->execute([(int)$user['id']]);
    setFlash('success', t('msg_history_cleared'));
    redirect('history.php');
}

$stmt = $pdo->prepare(
    'SELECT rh.*, d.title, d.author, d.publication_year, d.category,
            sp.name_id AS prodi_name_id, sp.name_en AS prodi_name_en
     FROM reading_history rh
     JOIN documents d ON rh.document_id = d.id
     JOIN study_programs sp ON d.study_program_id = sp.id
     WHERE rh.user_id = ?
     ORDER BY rh.last_accessed_at DESC'
);
$stmt->execute([(int)$user['id']]);
$history = $stmt->fetchAll();

$pageTitle = t('nav_history');
$activePage = 'history';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1><?= e(t('history_title')) ?></h1>
            <p><?= e(t('history_subtitle')) ?></p>
        </div>
        <?php if (!empty($history)): ?>
            <form method="post" action="history.php" onsubmit="return confirm('<?= e(t('confirm_clear_history')) ?>');">
                <?= csrfField() ?>
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="btn btn-outline-dark btn-sm" style="color:var(--danger);"><?= e(t('clear_history')) ?></button>
            </form>
        <?php endif; ?>
    </div>

    <?php if (empty($history)): ?>
        <div class="card" style="text-align:center;padding:44px 20px;">
            <p style="margin:0 0 14px;color:var(--text-muted);"><?= e(t('no_history')) ?></p>
            <a href="index.php" class="btn btn-primary btn-sm"><?= e(t('nav_catalog')) ?></a>
        </div>
    <?php else: ?>
        <div class="card table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= e(t('doc_title_label')) ?></th>
                        <th><?= e(t('category')) ?></th>
                        <th><?= e(t('study_program')) ?></th>
                        <th><?= e(t('actions')) ?></th>
                        <th><?= e(t('access_count')) ?></th>
                        <th><?= e(t('last_accessed')) ?></th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($history as $item): ?>
                        <tr>
                            <td>
                                <a href="document.php?id=<?= (int)$item['document_id'] ?>"><strong><?= e($item['title']) ?></strong></a><br>
                                <small style="color:var(--text-muted);"><?= e($item['author']) ?> (<?= (int)$item['publication_year'] ?>)</small>
                            </td>
                            <td><span class="badge <?= e(categoryBadgeClass($item['category'])) ?>"><?= e(categoryLabel($item['category'])) ?></span></td>
                            <td><?= e(currentLang() === 'en' ? $item['prodi_name_en'] : $item['prodi_name_id']) ?></td>
                            <td><?= e(t('action_' . $item['action_type'])) ?></td>
                            <td><?= (int)$item['access_count'] ?>&times;</td>
                            <td><?= e(formatDate($item['last_accessed_at'])) ?></td>
                            <td>
                                <a href="document.php?id=<?= (int)$item['document_id'] ?>" class="btn btn-primary btn-sm"><?= e(t('read_preview')) ?></a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
