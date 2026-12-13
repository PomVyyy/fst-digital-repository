<?php
/**
 * Toggle Favorite / Bookmark for a Document
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

requireValidCsrf('index.php');

$docId = (int)($_POST['document_id'] ?? 0);
$redirectTarget = (string)($_POST['redirect'] ?? ('document.php?id=' . $docId));
if ($redirectTarget === '' || str_contains($redirectTarget, '://') || str_starts_with($redirectTarget, '//')) {
    $redirectTarget = 'index.php';
}

$pdo = getDB();
$docChk = $pdo->prepare('SELECT id FROM documents WHERE id = ? LIMIT 1');
$docChk->execute([$docId]);
if (!$docChk->fetch()) {
    redirect('index.php');
}

$chk = $pdo->prepare('SELECT id FROM bookmarks WHERE user_id = ? AND document_id = ? LIMIT 1');
$chk->execute([(int)$user['id'], $docId]);
$existing = $chk->fetch();

if ($existing) {
    $pdo->prepare('DELETE FROM bookmarks WHERE id = ?')->execute([(int)$existing['id']]);
    setFlash('info', t('msg_bookmark_removed'));
} else {
    $pdo->prepare('INSERT INTO bookmarks (user_id, document_id, created_at) VALUES (?, ?, ?)')->execute([
        (int)$user['id'],
        $docId,
        date('Y-m-d H:i:s'),
    ]);
    setFlash('success', t('msg_bookmark_added'));
}

redirect($redirectTarget);
