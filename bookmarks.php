<?php
/**
 * User's Bookmarked / Favorite Documents
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = requireLogin();

$stmt = getDB()->prepare(
    'SELECT d.*, sp.code AS prodi_code, sp.name_id AS prodi_name_id, sp.name_en AS prodi_name_en, b.created_at AS bookmarked_at
     FROM bookmarks b
     JOIN documents d ON b.document_id = d.id
     JOIN study_programs sp ON d.study_program_id = sp.id
     WHERE b.user_id = ?
     ORDER BY b.created_at DESC'
);
$stmt->execute([(int)$user['id']]);
$bookmarks = $stmt->fetchAll();

$pageTitle = t('nav_bookmarks');
$activePage = 'bookmarks';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1><?= e(t('bookmarks_title')) ?></h1>
            <p><?= e(t('bookmarks_subtitle')) ?></p>
        </div>
        <a href="index.php" class="btn btn-outline-dark btn-sm"><?= e(t('nav_catalog')) ?></a>
    </div>

    <?php if (empty($bookmarks)): ?>
        <div class="card" style="text-align:center;padding:44px 20px;">
            <p style="margin:0 0 14px;color:var(--text-muted);"><?= e(t('no_bookmarks')) ?></p>
            <a href="index.php" class="btn btn-primary btn-sm"><?= e(t('nav_catalog')) ?></a>
        </div>
    <?php else: ?>
        <div class="doc-grid">
            <?php foreach ($bookmarks as $doc): ?>
                <article class="doc-card">
                    <div>
                        <div class="doc-badges">
                            <span class="badge <?= e(categoryBadgeClass($doc['category'])) ?>"><?= e(categoryLabel($doc['category'])) ?></span>
                            <span class="badge badge-prodi"><?= e(currentLang() === 'en' ? $doc['prodi_name_en'] : $doc['prodi_name_id']) ?></span>
                        </div>
                        <h2 class="doc-title"><a href="document.php?id=<?= (int)$doc['id'] ?>"><?= e($doc['title']) ?></a></h2>
                        <div class="doc-meta"><?= e($doc['author']) ?> &bull; <?= (int)$doc['publication_year'] ?></div>
                        <p class="doc-abstract"><?= e($doc['abstract']) ?></p>
                    </div>
                    <div class="doc-footer">
                        <div class="doc-stats">
                            <span>&#11015; <?= (int)$doc['download_count'] ?></span>
                        </div>
                        <div style="display:flex;gap:8px;">
                            <form method="post" action="bookmark_toggle.php" class="inline-form">
                                <?= csrfField() ?>
                                <input type="hidden" name="document_id" value="<?= (int)$doc['id'] ?>">
                                <input type="hidden" name="redirect" value="bookmarks.php">
                                <button type="submit" class="btn btn-bookmark saved btn-sm" title="<?= e(t('bookmark_saved')) ?>">&#9733;</button>
                            </form>
                            <a href="document.php?id=<?= (int)$doc['id'] ?>" class="btn btn-primary btn-sm"><?= e(t('read_preview')) ?></a>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
