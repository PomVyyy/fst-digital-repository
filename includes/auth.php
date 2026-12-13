<?php
/**
 * Authentication, Role-Based Access Control (RBAC), CSRF & Flash Helpers
 */

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/lang.php';

function currentUser(): ?array
{
    static $cachedUser = false;
    if ($cachedUser !== false) {
        return $cachedUser;
    }

    if (empty($_SESSION['user_id'])) {
        $cachedUser = null;
        return null;
    }

    $stmt = getDB()->prepare('SELECT id, full_name, email, nim_nidn, study_program_id, role, is_active, has_password, email_verified_at, oauth_provider, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$_SESSION['user_id']]);
    $user = $stmt->fetch();

    if (!$user || (int)$user['is_active'] !== 1) {
        unset($_SESSION['user_id']);
        $cachedUser = null;
        return null;
    }

    $cachedUser = $user;
    return $cachedUser;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isAdmin(): bool
{
    $user = currentUser();
    return $user !== null && $user['role'] === 'admin';
}

function canManageDocument(array $doc): bool
{
    $user = currentUser();
    if ($user === null) {
        return false;
    }
    if ($user['role'] === 'admin') {
        return true;
    }
    return (int)$doc['user_id'] === (int)$user['id'];
}

function setFlash(string $type, string $message): void
{
    $_SESSION['flash'][] = [
        'type' => $type,
        'message' => $message,
    ];
}

function getFlashes(): array
{
    $flashes = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $flashes;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function requireLogin(): array
{
    $user = currentUser();
    if ($user === null) {
        setFlash('warning', t('msg_login_required'));
        $next = urlencode($_SERVER['REQUEST_URI'] ?? 'index.php');
        redirect('login.php?next=' . $next);
    }
    return $user;
}

function requireAdmin(): array
{
    $user = requireLogin();
    if ($user['role'] !== 'admin') {
        setFlash('error', t('msg_admin_required'));
        redirect('index.php');
    }
    return $user;
}

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function verifyCsrf(?string $token): bool
{
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function requireValidCsrf(string $redirectBack = 'index.php'): void
{
    $token = $_POST['csrf_token'] ?? null;
    if (!verifyCsrf($token)) {
        setFlash('error', t('msg_csrf_invalid'));
        redirect($redirectBack);
    }
}
