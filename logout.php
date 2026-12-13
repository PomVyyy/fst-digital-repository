<?php
/**
 * Logout Handler
 */

declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requireValidCsrf('index.php');
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
    setFlash('success', t('msg_logout_success'));
}

redirect('index.php');
