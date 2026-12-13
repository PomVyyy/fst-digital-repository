<?php
/**
 * Repository Statistics Dashboard (Bonus Feature: Stats by Category & Study Program)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$pdo = getDB();

// KPI Metrics
$totalDocs = (int)$pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
$totalDownloads = (int)$pdo->query('SELECT COALESCE(SUM(download_count), 0) FROM documents')->fetchColumn();
$totalUsers = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
$avgRatingAll = round((float)$pdo->query('SELECT COALESCE(AVG(rating), 0) FROM ratings_comments')->fetchColumn(), 2);

// By Category
$catRows = $pdo->query('SELECT category, COUNT(*) AS total FROM documents GROUP BY category')->fetchAll();
$catMap = [];
foreach ($catRows as $r) {
    $catMap[$r['category']] = (int)$r['total'];
}
$maxCat = max(1, ...array_values($catMap ?: [1]));

// By Study Program
$prodiStats = $pdo->query(
    'SELECT sp.id, sp.code, sp.name_id, sp.name_en, COUNT(d.id) AS total
     FROM study_programs sp
     LEFT JOIN documents d ON d.study_program_id = sp.id
     GROUP BY sp.id, sp.code, sp.name_id, sp.name_en
     ORDER BY total DESC, sp.name_id ASC'
)->fetchAll();
$maxProdi = 1;
foreach ($prodiStats as $ps) {
    if ((int)$ps['total'] > $maxProdi) {
        $maxProdi = (int)$ps['total'];
    }
}

// Top Downloaded
$topDownloaded = $pdo->query(
    'SELECT d.id, d.title, d.author, d.category, d.download_count, sp.code AS prodi_code
     FROM documents d
     JOIN study_programs sp ON d.study_program_id = sp.id
     ORDER BY d.download_count DESC, d.view_count DESC
     LIMIT 5'
)->fetchAll();

// Top Rated
$topRated = $pdo->query(
    'SELECT d.id, d.title, d.author, d.category, COALESCE(AVG(rc.rating), 0) AS avg_rating, COUNT(rc.id) AS reviews
     FROM documents d
     LEFT JOIN ratings_comments rc ON rc.document_id = d.id
     GROUP BY d.id, d.title, d.author, d.category
     ORDER BY avg_rating DESC, reviews DESC
     LIMIT 5'
)->fetchAll();

$pageTitle = t('nav_dashboard');
$activePage = 'dashboard';
require __DIR__ . '/includes/header.php';
?>

<div class="container">
    <div class="page-header">
        <div>
            <h1><?= e(t('dashboard_title')) ?></h1>
            <p><?= e(t('dashboard_subtitle')) ?></p>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label"><?= e(t('total_documents')) ?></div>
            <div class="kpi-value"><?= $totalDocs ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label"><?= e(t('total_downloads')) ?></div>
            <div class="kpi-value"><?= $totalDownloads ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label"><?= e(t('total_users')) ?></div>
            <div class="kpi-value"><?= $totalUsers ?></div>
        </div>
        <div class="kpi-card">
            <div class="kpi-label"><?= e(t('avg_rating')) ?></div>
            <div class="kpi-value"><?= number_format($avgRatingAll, 1) ?> / 5</div>
        </div>
    </div>

    <!-- Visual Charts -->
    <div class="chart-grid">
        <div class="card">
            <h2 style="margin:0;font-size:1.1rem;color:var(--navy);"><?= e(t('docs_by_category')) ?></h2>
            <div class="bar-chart">
                <?php foreach (DOCUMENT_CATEGORIES as $cat): ?>
                    <?php
                    $cnt = $catMap[$cat] ?? 0;
                    $pct = $totalDocs > 0 ? round(($cnt / $maxCat) * 100) : 0;
                    ?>
                    <div class="bar-row">
                        <a href="index.php?category=<?= urlencode($cat) ?>"><strong><?= e(categoryLabel($cat)) ?></strong></a>
                        <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%;"></div></div>
                        <span class="bar-count"><?= $cnt ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="card">
            <h2 style="margin:0;font-size:1.1rem;color:var(--navy);"><?= e(t('docs_by_prodi')) ?></h2>
            <div class="bar-chart">
                <?php foreach ($prodiStats as $ps): ?>
                    <?php
                    $cnt = (int)$ps['total'];
                    $pct = $totalDocs > 0 ? round(($cnt / $maxProdi) * 100) : 0;
                    ?>
                    <div class="bar-row">
                        <a href="index.php?prodi=<?= (int)$ps['id'] ?>"><strong><?= e(prodiName($ps)) ?></strong></a>
                        <div class="bar-track"><div class="bar-fill" style="width:<?= $pct ?>%;background:linear-gradient(90deg,#0f2942,#1d6fa5);"></div></div>
                        <span class="bar-count"><?= $cnt ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Top Documents Tables -->
    <div class="chart-grid">
        <div class="card table-wrap">
            <h2 style="margin:0 0 12px;font-size:1.1rem;color:var(--navy);"><?= e(t('top_downloaded')) ?></h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= e(t('doc_title_label')) ?></th>
                        <th><?= e(t('category')) ?></th>
                        <th><?= e(t('downloads')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topDownloaded as $td): ?>
                        <tr>
                            <td>
                                <a href="document.php?id=<?= (int)$td['id'] ?>"><strong><?= e($td['title']) ?></strong></a><br>
                                <small style="color:var(--text-muted);"><?= e($td['author']) ?> (<?= e($td['prodi_code']) ?>)</small>
                            </td>
                            <td><span class="badge <?= e(categoryBadgeClass($td['category'])) ?>"><?= e(categoryLabel($td['category'])) ?></span></td>
                            <td><strong><?= (int)$td['download_count'] ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="card table-wrap">
            <h2 style="margin:0 0 12px;font-size:1.1rem;color:var(--navy);"><?= e(t('top_rated')) ?></h2>
            <table class="data-table">
                <thead>
                    <tr>
                        <th><?= e(t('doc_title_label')) ?></th>
                        <th><?= e(t('rating')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($topRated as $tr): ?>
                        <?php $avg = round((float)$tr['avg_rating'], 1); ?>
                        <tr>
                            <td>
                                <a href="document.php?id=<?= (int)$tr['id'] ?>"><strong><?= e($tr['title']) ?></strong></a><br>
                                <small style="color:var(--text-muted);"><?= e($tr['author']) ?></small>
                            </td>
                            <td>
                                <?= renderStars($avg) ?> <strong><?= number_format($avg, 1) ?></strong>
                                <small style="color:var(--text-muted);">(<?= (int)$tr['reviews'] ?>)</small>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>
