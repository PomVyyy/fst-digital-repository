<?php
/**
 * Document Detail, Inline PDF Reader, Bookmarks, Ratings & Comments
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$pdo = getDB();

$stmt = $pdo->prepare(
    'SELECT d.*, u.full_name AS uploader_name, sp.code AS prodi_code, sp.name_id AS prodi_name_id, sp.name_en AS prodi_name_en
     FROM documents d
     JOIN users u ON d.user_id = u.id
     JOIN study_programs sp ON d.study_program_id = sp.id
     WHERE d.id = ? LIMIT 1'
);
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    setFlash('error', currentLang() === 'en' ? 'Document not found.' : 'Dokumen tidak ditemukan.');
    redirect('index.php');
}

// Increment view_count once per session per document view
if (!isset($_SESSION['viewed_docs'][$id])) {
    $pdo->prepare('UPDATE documents SET view_count = view_count + 1 WHERE id = ?')->execute([$id]);
    $_SESSION['viewed_docs'][$id] = true;
    $doc['view_count'] = (int)$doc['view_count'] + 1;
}

$user = currentUser();
if ($user) {
    recordReadingHistory((int)$user['id'], $id, 'view');
}

// Check bookmark status
$isBookmarked = false;
$myReview = null;
if ($user) {
    $bmStmt = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = ? AND document_id = ? LIMIT 1');
    $bmStmt->execute([(int)$user['id'], $id]);
    $isBookmarked = (bool)$bmStmt->fetch();

    $mrStmt = $pdo->prepare('SELECT * FROM ratings_comments WHERE user_id = ? AND document_id = ? LIMIT 1');
    $mrStmt->execute([(int)$user['id'], $id]);
    $myReview = $mrStmt->fetch() ?: null;
}

// Rating aggregate & comments
$aggStmt = $pdo->prepare('SELECT COALESCE(AVG(rating), 0) AS avg_rating, COUNT(*) AS total_reviews FROM ratings_comments WHERE document_id = ?');
$aggStmt->execute([$id]);
$ratingStats = $aggStmt->fetch();
$avgRating = round((float)$ratingStats['avg_rating'], 1);
$totalReviews = (int)$ratingStats['total_reviews'];

$reviewsStmt = $pdo->prepare(
    'SELECT rc.*, u.full_name, u.role
     FROM ratings_comments rc
     JOIN users u ON rc.user_id = u.id
     WHERE rc.document_id = ?
     ORDER BY rc.updated_at DESC'
);
$reviewsStmt->execute([$id]);
$reviews = $reviewsStmt->fetchAll();

$keywords = array_filter(array_map('trim', explode(',', $doc['keywords'])));

$pageTitle = $doc['title'];
require __DIR__ . '/includes/header.php';
?>

<div class="container" style="padding-top:24px;">
    <div style="margin-bottom:14px;">
        <a href="index.php">&larr; <?= e(t('nav_catalog')) ?></a>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="doc-badges">
                    <span class="badge <?= e(categoryBadgeClass($doc['category'])) ?>"><?= e(categoryLabel($doc['category'])) ?></span>
                    <span class="badge badge-prodi"><?= e(currentLang() === 'en' ? $doc['prodi_name_en'] : $doc['prodi_name_id']) ?> (<?= e($doc['prodi_code']) ?>)</span>
                </div>

                <h1 style="margin:0 0 10px;color:var(--navy);font-size:1.5rem;line-height:1.3;"><?= e($doc['title']) ?></h1>

                <div class="doc-meta" style="font-size:0.92rem;">
                    <strong><?= e(t('author')) ?>:</strong> <?= e($doc['author']) ?> &bull;
                    <strong><?= e(t('year')) ?>:</strong> <?= (int)$doc['publication_year'] ?> &bull;
                    <?= renderStars($avgRating) ?> <strong><?= number_format($avgRating, 1) ?></strong>
                    (<?= e(t('reviews_count', ['count' => $totalReviews])) ?>)
                </div>

                <h3 style="margin:18px 0 8px;font-size:1rem;color:var(--navy);"><?= e(t('abstract')) ?></h3>
                <p style="margin:0 0 16px;color:#334155;white-space:pre-line;"><?= e($doc['abstract']) ?></p>

                <div class="keyword-list" style="margin-bottom:6px;">
                    <?php foreach ($keywords as $kw): ?>
                        <a href="index.php?q=<?= urlencode($kw) ?>" class="keyword-tag">#<?= e($kw) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Inline Browser PDF Preview -->
            <div class="pdf-viewer-box" id="pdfViewerBox">
                <div class="pdf-viewer-toolbar">
                    <strong><?= e(t('pdf_preview_title')) ?> — <?= e($doc['original_file_name']) ?></strong>
                    <div style="display:flex;gap:8px;">
                        <button type="button" id="pdfFullscreenBtn" class="btn btn-outline btn-sm"><?= e(t('open_fullscreen')) ?></button>
                        <a href="view_pdf.php?id=<?= $id ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Tab &nearr;</a>
                    </div>
                </div>
                <iframe src="view_pdf.php?id=<?= $id ?>#toolbar=1" class="pdf-iframe" title="<?= e($doc['title']) ?>">
                    <p style="color:#fff;padding:20px;">
                        <?= e(t('pdf_fallback')) ?>
                        <a href="download.php?id=<?= $id ?>"><?= e(t('download_pdf')) ?></a>
                    </p>
                </iframe>
            </div>

            <!-- Ratings & Comments -->
            <div class="card" style="margin-top:24px;" id="reviews">
                <h2 style="margin:0 0 16px;font-size:1.2rem;color:var(--navy);"><?= e(t('ratings_comments')) ?></h2>

                <?php if ($user): ?>
                    <form method="post" action="comment_submit.php" style="margin-bottom:22px;padding-bottom:20px;border-bottom:1px solid var(--border);">
                        <?= csrfField() ?>
                        <input type="hidden" name="document_id" value="<?= $id ?>">

                        <div class="form-group">
                            <label><?= e(t('your_rating')) ?> *</label>
                            <div class="star-input">
                                <?php $selectedStar = $myReview ? (int)$myReview['rating'] : 5; ?>
                                <?php for ($s = 5; $s >= 1; $s--): ?>
                                    <input type="radio" id="star<?= $s ?>" name="rating" value="<?= $s ?>" <?= $selectedStar === $s ? 'checked' : '' ?>>
                                    <label for="star<?= $s ?>" title="<?= $s ?>">&#9733;</label>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="comment"><?= e(t('your_comment')) ?> *</label>
                            <textarea id="comment" name="comment" class="form-control" rows="3" placeholder="<?= e(t('comment_placeholder')) ?>" required><?= e($myReview['comment'] ?? '') ?></textarea>
                        </div>

                        <button type="submit" class="btn btn-primary btn-sm">
                            <?= e($myReview ? t('update_review') : t('submit_review')) ?>
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-info" style="margin-bottom:18px;">
                        <span><?= e(t('login_to_review')) ?></span>
                        <a href="login.php?next=<?= urlencode('document.php?id=' . $id) ?>" class="btn btn-primary btn-sm"><?= e(t('nav_login')) ?></a>
                    </div>
                <?php endif; ?>

                <?php if (empty($reviews)): ?>
                    <p style="color:var(--text-muted);margin:0;"><?= e(t('no_comments')) ?></p>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="comment-item">
                            <div class="comment-head">
                                <div>
                                    <strong><?= e($rev['full_name']) ?></strong>
                                    <?php if ($rev['role'] === 'admin'): ?>
                                        <span class="badge badge-jurnal" style="margin-left:6px;"><?= e(t('role_admin')) ?></span>
                                    <?php endif; ?>
                                    <span style="margin-left:8px;"><?= renderStars((float)$rev['rating']) ?></span>
                                </div>
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <small style="color:var(--text-muted);"><?= e(formatDate($rev['updated_at'])) ?></small>
                                    <?php if ($user && ((int)$rev['user_id'] === (int)$user['id'] || $user['role'] === 'admin')): ?>
                                        <form method="post" action="comment_submit.php" class="inline-form">
                                            <?= csrfField() ?>
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="document_id" value="<?= $id ?>">
                                            <input type="hidden" name="review_id" value="<?= (int)$rev['id'] ?>">
                                            <button type="submit" class="btn btn-outline-dark btn-sm" style="padding:2px 8px;font-size:0.75rem;color:var(--danger);">
                                                <?= e(t('delete_comment')) ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <p style="margin:0;color:#334155;font-size:0.92rem;white-space:pre-line;"><?= e($rev['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Sidebar Actions & Metadata -->
        <aside>
            <div class="card" style="margin-bottom:18px;">
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <a href="download.php?id=<?= $id ?>" class="btn btn-primary">
                        &#11015; <?= e(t('download_pdf')) ?>
                    </a>

                    <?php if ($user): ?>
                        <form method="post" action="bookmark_toggle.php">
                            <?= csrfField() ?>
                            <input type="hidden" name="document_id" value="<?= $id ?>">
                            <input type="hidden" name="redirect" value="document.php?id=<?= $id ?>">
                            <button type="submit" class="btn btn-bookmark <?= $isBookmarked ? 'saved' : '' ?>" style="width:100%;">
                                <?= $isBookmarked ? '&#9733; ' . e(t('bookmark_saved')) : '&#9734; ' . e(t('bookmark_add')) ?>
                            </button>
                        </form>
                    <?php endif; ?>

                    <?php if (canManageDocument($doc)): ?>
                        <hr style="border:none;border-top:1px solid var(--border);margin:4px 0;">
                        <a href="edit.php?id=<?= $id ?>" class="btn btn-outline-dark"><?= e(t('edit_doc')) ?></a>
                        <form method="post" action="delete.php" onsubmit="return confirm('<?= e(t('confirm_delete')) ?>');">
                            <?= csrfField() ?>
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <button type="submit" class="btn btn-danger" style="width:100%;"><?= e(t('delete_doc')) ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <h3 style="margin:0 0 12px;font-size:1rem;color:var(--navy);"><?= e(t('file_info')) ?></h3>
                <ul class="meta-list">
                    <li><span class="meta-label"><?= e(t('category')) ?></span><span class="meta-val"><?= e(categoryLabel($doc['category'])) ?></span></li>
                    <li><span class="meta-label"><?= e(t('study_program')) ?></span><span class="meta-val"><?= e(currentLang() === 'en' ? $doc['prodi_name_en'] : $doc['prodi_name_id']) ?></span></li>
                    <li><span class="meta-label"><?= e(t('year')) ?></span><span class="meta-val"><?= (int)$doc['publication_year'] ?></span></li>
                    <li><span class="meta-label"><?= e(t('uploaded_by')) ?></span><span class="meta-val"><?= e($doc['uploader_name']) ?></span></li>
                    <li><span class="meta-label"><?= e(t('uploaded_at')) ?></span><span class="meta-val"><?= e(formatDate($doc['created_at'])) ?></span></li>
                    <li><span class="meta-label">PDF Size</span><span class="meta-val"><?= e(formatFileSize((int)$doc['file_size'])) ?></span></li>
                    <li><span class="meta-label"><?= e(t('views')) ?></span><span class="meta-val"><?= (int)$doc['view_count'] ?></span></li>
                    <li><span class="meta-label"><?= e(t('downloads')) ?></span><span class="meta-val"><?= (int)$doc['download_count'] ?></span></li>
                </ul>
            </div>
        </aside>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
