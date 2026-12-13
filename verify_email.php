<?php
/**
 * Email Verification Handler (for token links when SMTP/Resend is enabled)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$token = trim((string)($_GET['token'] ?? ''));

if ($token === '') {
    setFlash('error', currentLang() === 'en' ? 'Invalid verification link.' : 'Tautan verifikasi tidak valid.');
    redirect('login.php');
}

$pdo = getDB();
$stmt = $pdo->prepare('SELECT id, full_name, email_verified_at FROM users WHERE verification_token = ? LIMIT 1');
$stmt->execute([$token]);
$user = $stmt->fetch();

if (!$user) {
    setFlash('error', currentLang() === 'en' ? 'Verification link is invalid or already used.' : 'Tautan verifikasi tidak ditemukan atau sudah digunakan.');
    redirect('login.php');
}

$pdo->prepare('UPDATE users SET email_verified_at = ?, verification_token = NULL WHERE id = ?')
    ->execute([date('Y-m-d H:i:s'), (int)$user['id']]);

setFlash('success', currentLang() === 'en'
    ? 'Email verified successfully! You can now sign in.'
    : 'Email berhasil diverifikasi! Silakan masuk dengan akun Anda.');
redirect('login.php');
