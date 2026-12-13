<?php
/**
 * AJAX Endpoint: Live Email Eligibility & DNS MX Check
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

$email = strtolower(trim((string)($_GET['email'] ?? $_POST['email'] ?? '')));
$result = validateEmailEligibility($email, true);

if (!$result['ok']) {
    echo json_encode([
        'ok' => false,
        'is_demo' => false,
        'domain' => $result['domain'],
        'mx_active' => $result['mx_active'],
        'message' => $result['error'],
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Check if already registered
$chk = getDB()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
$chk->execute([$email]);
if ($chk->fetch()) {
    echo json_encode([
        'ok' => false,
        'is_demo' => $result['is_demo'],
        'domain' => $result['domain'],
        'mx_active' => $result['mx_active'],
        'message' => currentLang() === 'en' ? 'This email is already registered.' : 'Email ini sudah terdaftar.',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$msg = currentLang() === 'en'
    ? "Email domain @{$result['domain']} is allowed and mail server (MX) is active."
    : "Domain email @{$result['domain']} diizinkan & server email (MX) aktif.";

echo json_encode([
    'ok' => true,
    'is_demo' => $result['is_demo'],
    'domain' => $result['domain'],
    'mx_active' => $result['mx_active'],
    'message' => $msg,
], JSON_UNESCAPED_UNICODE);
