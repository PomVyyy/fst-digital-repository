<?php
/**
 * OAuth 2.0 Initiation Endpoint (Google, Microsoft / Outlook, Yahoo)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/oauth.php';

if (isLoggedIn()) {
    redirect('index.php');
}

$provider = strtolower(trim((string)($_GET['provider'] ?? '')));
$mode = ($_GET['mode'] ?? 'login') === 'register' ? 'register' : 'login';
$next = (string)($_GET['next'] ?? 'index.php');
if ($next === '' || str_contains($next, '://') || str_starts_with($next, '//')) {
    $next = 'index.php';
}

$backPage = $mode === 'register' ? 'register.php' : 'login.php';
$cfg = getOAuthProvider($provider);

if (!$cfg) {
    setFlash('error', currentLang() === 'en' ? 'Unknown login provider.' : 'Provider login tidak dikenal.');
    redirect($backPage);
}

if (!isOAuthProviderEnabled($provider)) {
    $envPrefix = strtoupper($provider === 'microsoft' ? 'MICROSOFT' : $provider);
    $redirectUri = getOAuthRedirectUri($provider);
    $msg = currentLang() === 'en'
        ? "{$cfg['label']} OAuth is not configured yet. Add {$envPrefix}_CLIENT_ID and {$envPrefix}_CLIENT_SECRET in Railway Variables (Redirect URI: {$redirectUri})."
        : "Login {$cfg['label']} belum dikonfigurasi. Tambahkan {$envPrefix}_CLIENT_ID dan {$envPrefix}_CLIENT_SECRET di Railway Variables (Redirect URI: {$redirectUri}).";
    setFlash('warning', $msg);
    redirect($backPage);
}

$state = bin2hex(random_bytes(24));
$_SESSION['oauth_state'] = $state;
$_SESSION['oauth_provider'] = $provider;
$_SESSION['oauth_mode'] = $mode;
$_SESSION['oauth_next'] = $next;

$authUrl = buildOAuthAuthorizeUrl($provider, $state);
if (!$authUrl) {
    setFlash('error', currentLang() === 'en' ? 'Unable to start OAuth login.' : 'Gagal memulai autentikasi OAuth.');
    redirect($backPage);
}

redirect($authUrl);
