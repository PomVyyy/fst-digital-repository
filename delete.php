<?php
/**
 * Delete Academic Document (Delete)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$user = requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

requireValidCsrf('index.php');

$id = (int)($_POST['id'] ?? 0);
$stmt = getDB()->prepare('SELECT * FROM documents WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    setFlash('error', currentLang() === 'en' ? 'Document not found.' : 'Dokumen tidak ditemukan.');
    redirect('index.php');
}

if (!canManageDocument($doc)) {
    setFlash('error', t('msg_forbidden'));
    redirect('document.php?id=' . $id);
}

$del = getDB()->prepare('DELETE FROM documents WHERE id = ?');
$del->execute([$id]);
deleteDocumentFile($doc['file_name']);

setFlash('success', t('msg_doc_deleted'));

$returnTo = (string)($_POST['return_to'] ?? 'index.php');
if ($returnTo === 'admin') {
    redirect('admin.php?tab=documents');
}
redirect('index.php');
