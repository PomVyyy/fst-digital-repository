<?php
/**
 * Google OAuth 2.0 Helper
 */

declare(strict_types=1);

require_once __DIR__ . '/mailer.php';

function getOAuthProviders(): array
{
    return [
        'google' => [
            'label' => 'Google',
            'client_id' => GOOGLE_CLIENT_ID,
            'client_secret' => GOOGLE_CLIENT_SECRET,
            'auth_url' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token_url' => 'https://oauth2.googleapis.com/token',
            'userinfo_url' => 'https://openidconnect.googleapis.com/v1/userinfo',
            'scope' => 'openid email profile',
            'extra_params' => ['prompt' => 'select_account'],
        ],
    ];
}

function getOAuthProvider(string $provider): ?array
{
    $all = getOAuthProviders();
    return $all[$provider] ?? null;
}

function isOAuthProviderEnabled(string $provider): bool
{
    $cfg = getOAuthProvider($provider);
    return $cfg !== null && $cfg['client_id'] !== '' && $cfg['client_secret'] !== '';
}

function getOAuthRedirectUri(string $provider): string
{
    return buildAppBaseUrl() . '/oauth_callback.php?provider=' . urlencode($provider);
}

function buildOAuthAuthorizeUrl(string $provider, string $state): ?string
{
    $cfg = getOAuthProvider($provider);
    if (!$cfg || !isOAuthProviderEnabled($provider)) {
        return null;
    }

    $params = array_merge([
        'client_id' => $cfg['client_id'],
        'redirect_uri' => getOAuthRedirectUri($provider),
        'response_type' => 'code',
        'scope' => $cfg['scope'],
        'state' => $state,
    ], $cfg['extra_params']);

    return $cfg['auth_url'] . '?' . http_build_query($params);
}

function oauthHttpJson(string $url, string $method = 'GET', array $headers = [], ?string $body = null): array
{
    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $raw = curl_exec($ch);
        $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
    } else {
        $ctx = stream_context_create([
            'http' => [
                'method' => $method,
                'header' => implode("\r\n", $headers),
                'content' => $body ?? '',
                'timeout' => 15,
                'ignore_errors' => true,
            ],
        ]);
        $raw = @file_get_contents($url, false, $ctx);
        $status = 200;
        if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
            $status = (int)$m[1];
        }
    }

    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    return [
        'status' => $status,
        'data' => is_array($decoded) ? $decoded : [],
    ];
}

/**
 * Exchanges authorization code for access token and fetches normalized user profile.
 */
function exchangeOAuthCodeForProfile(string $provider, string $code): array
{
    $cfg = getOAuthProvider($provider);
    if (!$cfg || !isOAuthProviderEnabled($provider)) {
        return ['ok' => false, 'error' => 'OAuth provider is not configured.'];
    }

    $tokenBody = http_build_query([
        'client_id' => $cfg['client_id'],
        'client_secret' => $cfg['client_secret'],
        'code' => $code,
        'redirect_uri' => getOAuthRedirectUri($provider),
        'grant_type' => 'authorization_code',
    ]);

    $tokenResp = oauthHttpJson(
        $cfg['token_url'],
        'POST',
        [
            'Content-Type: application/x-www-form-urlencoded',
            'Accept: application/json',
        ],
        $tokenBody
    );

    $accessToken = (string)($tokenResp['data']['access_token'] ?? '');
    if ($accessToken === '') {
        return ['ok' => false, 'error' => 'Failed to obtain access token from ' . $cfg['label'] . '.'];
    }

    $userResp = oauthHttpJson(
        $cfg['userinfo_url'],
        'GET',
        [
            'Authorization: Bearer ' . $accessToken,
            'Accept: application/json',
        ]
    );
    $info = $userResp['data'];
    if (empty($info)) {
        return ['ok' => false, 'error' => 'Failed to read profile from ' . $cfg['label'] . '.'];
    }

    $email = strtolower(trim((string)($info['email'] ?? '')));
    $name = trim((string)($info['name'] ?? trim(($info['given_name'] ?? '') . ' ' . ($info['family_name'] ?? ''))));
    $subject = (string)($info['sub'] ?? '');
    $verified = array_key_exists('email_verified', $info) ? (bool)$info['email_verified'] : true;

    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'error' => 'No valid email address returned by ' . $cfg['label'] . '.'];
    }

    if ($name === '') {
        $name = strstr($email, '@', true) ?: 'User';
    }

    return [
        'ok' => true,
        'email' => $email,
        'name' => $name,
        'subject' => $subject,
        'verified' => $verified,
    ];
}

function renderOAuthButtons(string $mode = 'login', string $next = 'index.php'): string
{
    $isEn = function_exists('currentLang') && currentLang() === 'en';
    $googleIcon = '<svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true"><path fill="#EA4335" d="M12 10.2v3.9h5.4c-.2 1.3-1.5 3.9-5.4 3.9-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.4 14.6 2.5 12 2.5 6.8 2.5 2.5 6.8 2.5 12s4.3 9.5 9.5 9.5c5.5 0 9.1-3.9 9.1-9.3 0-.6-.1-1.1-.2-1.6H12z"/><path fill="#FBBC05" d="M5.5 14.7A5.8 5.8 0 0 1 5.2 12c0-.9.2-1.9.5-2.7L2.6 6.9A9.5 9.5 0 0 0 2.5 17.1l3-2.4z"/><path fill="#34A853" d="M12 21.5c2.6 0 4.8-.9 6.4-2.3l-3.1-2.4c-.8.6-1.9 1-3.3 1-2.5 0-4.7-1.7-5.5-4l-3 2.3c1.6 3.2 4.8 5.4 8.5 5.4z"/><path fill="#4285F4" d="M21.1 12.2c0-.7-.1-1.3-.2-2H12v3.9h5.4c-.3 1.3-1 2.3-2.1 3l3.1 2.4c1.8-1.7 2.7-4.2 2.7-7.3z"/></svg>';

    $href = 'oauth_login.php?' . http_build_query([
        'provider' => 'google',
        'mode' => $mode,
        'next' => $next,
    ]);
    $label = $isEn ? 'Continue with Google' : 'Google';

    $html = '<div class="oauth-stack">'
        . '<a href="' . htmlspecialchars($href, ENT_QUOTES, 'UTF-8') . '" class="btn-oauth">'
        . $googleIcon . '<span>' . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</span></a>'
        . '</div>';

    if (!isOAuthProviderEnabled('google')) {
        $note = $isEn
            ? 'Add GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET in Railway Variables to enable Google sign-in.'
            : 'Isi GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET di Railway Variables untuk mengaktifkan login Google.';
        $html .= '<p class="oauth-setup-hint">' . htmlspecialchars($note, ENT_QUOTES, 'UTF-8') . '</p>';
    }

    $orLabel = $isEn ? 'or' : 'atau';
    $html .= '<div class="oauth-divider"><span>' . $orLabel . '</span></div>';
    return $html;
}
