<?php
/**
 * Submit, Update, or Delete Document Rating & Comment
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

$user = requireLogin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$docId = (int)($_POST['document_id'] ?? 0);
requireValidCsrf('document.php?id=' . $docId);

$pdo = getDB();
$action = (string)($_POST['action'] ?? 'save');

if ($action === 'delete') {
    $reviewId = (int)($_POST['review_id'] ?? 0);
    $stmt = $pdo->prepare('SELECT id, user_id FROM ratings_comments WHERE id = ? AND document_id = ? LIMIT 1');
    $stmt->execute([$reviewId, $docId]);
    $review = $stmt->fetch();

    if ($review && ((int)$review['user_id'] === (int)$user['id'] || $user['role'] === 'admin')) {
        $pdo->prepare('DELETE FROM ratings_comments WHERE id = ?')->execute([$reviewId]);
        setFlash('success', t('msg_comment_deleted'));
    } else {
        setFlash('error', t('msg_forbidden'));
    }
    redirect('document.php?id=' . $docId . '#reviews');
}

$rating = max(1, min(5, (int)($_POST['rating'] ?? 5)));
$comment = trim((string)($_POST['comment'] ?? ''));

if ($comment === '') {
    setFlash('error', currentLang() === 'en' ? 'Comment cannot be empty.' : 'Komentar tidak boleh kosong.');
    redirect('document.php?id=' . $docId . '#reviews');
}

$docChk = $pdo->prepare('SELECT id FROM documents WHERE id = ? LIMIT 1');
$docChk->execute([$docId]);
if (!$docChk->fetch()) {
    redirect('index.php');
}

$now = date('Y-m-d H:i:s');
$chk = $pdo->prepare('SELECT id FROM ratings_comments WHERE user_id = ? AND document_id = ? LIMIT 1');
$chk->execute([(int)$user['id'], $docId]);
$existing = $chk->fetch();

if ($existing) {
    $upd = $pdo->prepare('UPDATE ratings_comments SET rating = ?, comment = ?, updated_at = ? WHERE id = ?');
    $upd->execute([$rating, $comment, $now, (int)$existing['id']]);
} else {
    $ins = $pdo->prepare('INSERT INTO ratings_comments (user_id, document_id, rating, comment, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)');
    $ins->execute([(int)$user['id'], $docId, $rating, $comment, $now, $now]);
}

setFlash('success', t('msg_review_saved'));
redirect('document.php?id=' . $docId . '#reviews');
