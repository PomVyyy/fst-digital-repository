<?php
/**
 * Inline PDF Preview Streamer (Browser PDF Reader)
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = getDB()->prepare('SELECT id, file_name, original_file_name FROM documents WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$doc = $stmt->fetch();

if (!$doc) {
    http_response_code(404);
    exit('Document not found.');
}

$filePath = UPLOAD_DIR . DIRECTORY_SEPARATOR . basename($doc['file_name']);
if (!is_file($filePath)) {
    http_response_code(404);
    exit('PDF file not found on server.');
}

$user = currentUser();
if ($user) {
    recordReadingHistory((int)$user['id'], $id, 'preview');
}

$safeDisplayName = preg_replace('/[^A-Za-z0-9._-]/', '_', $doc['original_file_name']);
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $safeDisplayName . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=3600');

readfile($filePath);
exit;
