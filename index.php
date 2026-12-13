<?php
/**
 * Main Catalog: Search, Category & Program Studi Grouping, Sorting, and Pagination
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();
$user = currentUser();
$studyPrograms = getStudyPrograms();
$years = getAvailableYears();

// Query parameters
$q = trim((string)($_GET['q'] ?? ''));
$category = (string)($_GET['category'] ?? '');
$prodiId = (int)($_GET['prodi'] ?? 0);
$year = (int)($_GET['year'] ?? 0);
$sort = (string)($_GET['sort'] ?? 'newest');
$page = max(1, (int)($_GET['page'] ?? 1));

$where = [];
$params = [];

if ($q !== '') {
    $like = '%' . mb_strtolower($q) . '%';
    if (ctype_digit($q)) {
        $where[] = '(LOWER(d.title) LIKE ? OR LOWER(d.author) LIKE ? OR LOWER(d.keywords) LIKE ? OR d.publication_year = ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = (int)$q;
    } else {
        $where[] = '(LOWER(d.title) LIKE ? OR LOWER(d.author) LIKE ? OR LOWER(d.keywords) LIKE ?)';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }
}

if ($category !== '' && in_array($category, DOCUMENT_CATEGORIES, true)) {
    $where[] = 'd.category = ?';
    $params[] = $category;
} else {
    $category = '';
}

if ($prodiId > 0) {
    $where[] = 'd.study_program_id = ?';
    $params[] = $prodiId;
}

if ($year > 0) {
    $where[] = 'd.publication_year = ?';
    $params[] = $year;
}

$whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$orderBy = match ($sort) {
    'oldest'    => 'd.publication_year ASC, d.created_at ASC',
    'downloads' => 'd.download_count DESC, d.created_at DESC',
    'rating'    => 'avg_rating DESC, review_count DESC, d.created_at DESC',
    default     => 'd.created_at DESC, d.id DESC',
};

// Count total matching documents
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM documents d $whereSql");
$countStmt->execute($params);
$totalDocs = (int)$countStmt->fetchColumn();

$perPage = DOCS_PER_PAGE;
$totalPages = max(1, (int)ceil($totalDocs / $perPage));
if ($page > $totalPages) {
    $page = $totalPages;
}
$offset = ($page - 1) * $perPage;

// Fetch paginated documents with study program & rating summary
$sql = "SELECT d.*,
               sp.code AS prodi_code,
               sp.name_id AS prodi_name_id,
               sp.name_en AS prodi_name_en,
               COALESCE(AVG(rc.rating), 0) AS avg_rating,
               COUNT(rc.id) AS review_count
        FROM documents d
        JOIN study_programs sp ON d.study_program_id = sp.id
        LEFT JOIN ratings_comments rc ON rc.document_id = d.id
        $whereSql
        GROUP BY d.id, sp.code, sp.name_id, sp.name_en
        ORDER BY $orderBy
        LIMIT $perPage OFFSET $offset";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$documents = $stmt->fetchAll();

// Fetch logged-in user's bookmarked document IDs
$bookmarkedIds = [];
if ($user) {
    $bmStmt = $pdo->prepare('SELECT document_id FROM bookmarks WHERE user_id = ?');
    $bmStmt->execute([(int)$user['id']]);
    $bookmarkedIds = array_flip($bmStmt->fetchAll(PDO::FETCH_COLUMN));
}

$fromNum = $totalDocs > 0 ? $offset + 1 : 0;
$toNum = min($offset + $perPage, $totalDocs);

$pageTitle = t('nav_catalog');
$activePage = 'catalog';
require __DIR__ . '/includes/header.php';
?>

<section class="hero">
    <div class="container">
        <h1><?= e(t('hero_title')) ?></h1>
        <p><?= e(t('hero_subtitle')) ?></p>

        <form method="get" action="index.php" class="hero-search">
            <?php if ($category !== ''): ?><input type="hidden" name="category" value="<?= e($category) ?>"><?php endif; ?>
            <?php if ($prodiId > 0): ?><input type="hidden" name="prodi" value="<?= $prodiId ?>"><?php endif; ?>
            <?php if ($year > 0): ?><input type="hidden" name="year" value="<?= $year ?>"><?php endif; ?>
            <?php if ($sort !== 'newest'): ?><input type="hidden" name="sort" value="<?= e($sort) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="<?= e(t('search_placeholder')) ?>" aria-label="<?= e(t('search_btn')) ?>">
            <button type="submit" class="btn btn-primary"><?= e(t('search_btn')) ?></button>
        </form>

        <div class="category-pills">
            <?php
            $baseParams = $_GET;
            unset($baseParams['page'], $baseParams['category']);
            $allCatUrl = 'index.php' . (!empty($baseParams) ? '?' . http_build_query($baseParams) : '');
            ?>
            <a href="<?= e($allCatUrl) ?>" class="pill <?= $category === '' ? 'active' : '' ?>"><?= e(t('all_categories')) ?></a>
            <?php foreach (DOCUMENT_CATEGORIES as $cat): ?>
                <?php $catParams = array_merge($baseParams, ['category' => $cat]); ?>
                <a href="index.php?<?= e(http_build_query($catParams)) ?>" class="pill <?= $category === $cat ? 'active' : '' ?>">
                    <?= e(categoryLabel($cat)) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="container catalog-layout">
    <!-- Sidebar Filters -->
    <aside class="card sidebar-filter">
        <h3><?= e(t('filter_title')) ?></h3>
        <form method="get" action="index.php">
            <?php if ($q !== ''): ?>
                <input type="hidden" name="q" value="<?= e($q) ?>">
            <?php endif; ?>

            <div class="filter-group">
                <label for="filter_category"><?= e(t('filter_category')) ?></label>
                <select id="filter_category" name="category" class="form-control">
                    <option value=""><?= e(t('all_categories')) ?></option>
                    <?php foreach (DOCUMENT_CATEGORIES as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                            <?= e(categoryLabel($cat)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="filter_prodi"><?= e(t('filter_prodi')) ?></label>
                <select id="filter_prodi" name="prodi" class="form-control">
                    <option value="0"><?= e(t('all_prodi')) ?></option>
                    <?php foreach ($studyPrograms as $prodi): ?>
                        <option value="<?= (int)$prodi['id'] ?>" <?= $prodiId === (int)$prodi['id'] ? 'selected' : '' ?>>
                            <?= e(prodiName($prodi)) ?> (<?= e($prodi['code']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="filter_year"><?= e(t('filter_year')) ?></label>
                <select id="filter_year" name="year" class="form-control">
                    <option value="0"><?= e(t('all_years')) ?></option>
                    <?php foreach ($years as $yr): ?>
                        <option value="<?= (int)$yr ?>" <?= $year === (int)$yr ? 'selected' : '' ?>>
                            <?= (int)$yr ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="filter_sort"><?= e(t('sort_by')) ?></label>
                <select id="filter_sort" name="sort" class="form-control">
                    <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>><?= e(t('sort_newest')) ?></option>
                    <option value="oldest" <?= $sort === 'oldest' ? 'selected' : '' ?>><?= e(t('sort_oldest')) ?></option>
                    <option value="downloads" <?= $sort === 'downloads' ? 'selected' : '' ?>><?= e(t('sort_downloads')) ?></option>
                    <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>><?= e(t('sort_rating')) ?></option>
                </select>
            </div>

            <div style="display:flex;flex-direction:column;gap:8px;">
                <button type="submit" class="btn btn-primary"><?= e(t('search_btn')) ?></button>
                <a href="index.php" class="btn btn-outline-dark"><?= e(t('reset_filter')) ?></a>
            </div>
        </form>
    </aside>

    <!-- Document Grid & Pagination -->
    <section>
        <div class="results-toolbar">
            <div class="results-count">
                <?= e(t('showing_results', ['from' => $fromNum, 'to' => $toNum, 'total' => $totalDocs])) ?>
            </div>
            <?php if ($user): ?>
                <a href="upload.php" class="btn btn-primary btn-sm">+ <?= e(t('nav_upload')) ?></a>
            <?php endif; ?>
        </div>

        <?php if (empty($documents)): ?>
            <div class="card" style="text-align:center;padding:44px 20px;">
                <p style="margin:0 0 14px;color:var(--text-muted);"><?= e(t('no_documents')) ?></p>
                <a href="index.php" class="btn btn-outline-dark btn-sm"><?= e(t('reset_filter')) ?></a>
            </div>
        <?php else: ?>
            <div class="doc-grid">
                <?php foreach ($documents as $doc): ?>
                    <?php
                    $docId = (int)$doc['id'];
                    $avg = round((float)$doc['avg_rating'], 1);
                    $isSaved = isset($bookmarkedIds[$docId]);
                    $keywords = array_slice(array_filter(array_map('trim', explode(',', $doc['keywords']))), 0, 4);
                    ?>
                    <article class="doc-card">
                        <div>
                            <div class="doc-badges">
                                <span class="badge <?= e(categoryBadgeClass($doc['category'])) ?>"><?= e(categoryLabel($doc['category'])) ?></span>
                                <span class="badge badge-prodi"><?= e(currentLang() === 'en' ? $doc['prodi_name_en'] : $doc['prodi_name_id']) ?></span>
                            </div>

                            <h2 class="doc-title">
                                <a href="document.php?id=<?= $docId ?>"><?= e($doc['title']) ?></a>
                            </h2>

                            <div class="doc-meta">
                                <?= e($doc['author']) ?> &bull; <?= (int)$doc['publication_year'] ?>
                            </div>

                            <p class="doc-abstract"><?= e($doc['abstract']) ?></p>

                            <div class="keyword-list">
                                <?php foreach ($keywords as $kw): ?>
                                    <a href="index.php?q=<?= urlencode($kw) ?>" class="keyword-tag">#<?= e($kw) ?></a>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="doc-footer">
                            <div class="doc-stats">
                                <span title="<?= e(t('rating')) ?>"><?= renderStars($avg) ?> <?= number_format($avg, 1) ?></span>
                                <span title="<?= e(t('downloads')) ?>">&#11015; <?= (int)$doc['download_count'] ?></span>
                            </div>

                            <div style="display:flex;gap:6px;align-items:center;">
                                <?php if ($user): ?>
                                    <form method="post" action="bookmark_toggle.php" class="inline-form">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="document_id" value="<?= $docId ?>">
                                        <input type="hidden" name="redirect" value="<?= e($_SERVER['REQUEST_URI'] ?? 'index.php') ?>">
                                        <button type="submit" class="btn btn-bookmark btn-sm <?= $isSaved ? 'saved' : '' ?>" title="<?= e($isSaved ? t('bookmark_saved') : t('bookmark_add')) ?>">
                                            <?= $isSaved ? '&#9733;' : '&#9734;' ?>
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <a href="document.php?id=<?= $docId ?>" class="btn btn-primary btn-sm"><?= e(t('read_preview')) ?></a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Pagination">
                    <a href="<?= e(buildPaginationUrl(max(1, $page - 1))) ?>" class="page-link <?= $page <= 1 ? 'disabled' : '' ?>">&laquo;</a>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <a href="<?= e(buildPaginationUrl($p)) ?>" class="page-link <?= $p === $page ? 'active' : '' ?>"><?= $p ?></a>
                    <?php endfor; ?>
                    <a href="<?= e(buildPaginationUrl(min($totalPages, $page + 1))) ?>" class="page-link <?= $page >= $totalPages ? 'disabled' : '' ?>">&raquo;</a>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
