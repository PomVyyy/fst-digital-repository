<?php
/**
 * Shared HTML Header & Navigation Bar
 */
$pageTitle = $pageTitle ?? t('app_title');
$activePage = $activePage ?? '';
$user = currentUser();
$flashes = getFlashes();
$lang = currentLang();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> — <?= e(t('app_title')) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=1.2">
</head>
<body>
<header class="navbar">
    <div class="container navbar-inner">
        <a href="index.php" class="brand">
            <span class="brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/>
                    <path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>
                    <path d="M9 7h7M9 11h5"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>FST Repository</strong>
                <small><?= e(t('faculty')) ?></small>
            </span>
        </a>

        <button class="nav-toggle" id="navToggle" type="button" aria-label="Toggle Menu" aria-expanded="false">
            <span></span><span></span><span></span>
        </button>

        <nav class="nav-menu" id="navMenu">
            <ul class="nav-links">
                <li><a href="index.php" class="<?= $activePage === 'catalog' ? 'active' : '' ?>"><?= e(t('nav_catalog')) ?></a></li>
                <li><a href="dashboard.php" class="<?= $activePage === 'dashboard' ? 'active' : '' ?>"><?= e(t('nav_dashboard')) ?></a></li>
                <?php if ($user): ?>
                    <li><a href="upload.php" class="<?= $activePage === 'upload' ? 'active' : '' ?>"><?= e(t('nav_upload')) ?></a></li>
                    <li><a href="bookmarks.php" class="<?= $activePage === 'bookmarks' ? 'active' : '' ?>"><?= e(t('nav_bookmarks')) ?></a></li>
                    <li><a href="history.php" class="<?= $activePage === 'history' ? 'active' : '' ?>"><?= e(t('nav_history')) ?></a></li>
                    <li><a href="profile.php" class="<?= $activePage === 'profile' ? 'active' : '' ?>"><?= e(t('nav_profile')) ?></a></li>
                    <?php if ($user['role'] === 'admin'): ?>
                        <li><a href="admin.php" class="nav-admin <?= $activePage === 'admin' ? 'active' : '' ?>"><?= e(t('nav_admin')) ?></a></li>
                    <?php endif; ?>
                <?php endif; ?>
            </ul>

            <div class="nav-actions">
                <div class="lang-switcher" title="Language Switcher">
                    <a href="<?= e(langSwitchUrl('id')) ?>" class="lang-btn <?= $lang === 'id' ? 'active' : '' ?>">ID</a>
                    <a href="<?= e(langSwitchUrl('en')) ?>" class="lang-btn <?= $lang === 'en' ? 'active' : '' ?>">EN</a>
                </div>

                <?php if ($user): ?>
                    <a href="profile.php" class="user-pill" title="<?= e(t('nav_profile')) ?>">
                        <span class="user-avatar"><?= e(mb_strtoupper(mb_substr($user['full_name'], 0, 1))) ?></span>
                        <span class="user-meta">
                            <span class="user-name"><?= e($user['full_name']) ?></span>
                            <span class="user-role <?= $user['role'] === 'admin' ? 'role-admin' : 'role-user' ?>">
                                <?= e($user['role'] === 'admin' ? t('role_admin') : t('role_user')) ?>
                            </span>
                        </span>
                    </a>
                    <form action="logout.php" method="post" class="inline-form">
                        <?= csrfField() ?>
                        <button type="submit" class="btn btn-outline btn-sm"><?= e(t('nav_logout')) ?></button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="btn btn-outline btn-sm"><?= e(t('nav_login')) ?></a>
                    <a href="register.php" class="btn btn-primary btn-sm"><?= e(t('nav_register')) ?></a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>

<?php if (!empty($flashes)): ?>
<div class="container flash-stack">
    <?php foreach ($flashes as $f): ?>
        <div class="alert alert-<?= e($f['type']) ?>" role="alert">
            <span><?= e($f['message']) ?></span>
            <button type="button" class="alert-close" aria-label="Close">&times;</button>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main class="main-content">
