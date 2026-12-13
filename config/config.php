<?php
/**
 * Application Configuration - FST Digital Repository
 */

declare(strict_types=1);

define('APP_NAME', 'FST Digital Repository');
define('APP_VERSION', '1.0.0');
define('FACULTY_NAME_ID', 'Fakultas Sains dan Teknologi');
define('FACULTY_NAME_EN', 'Faculty of Science and Technology');

// Helper to read non-empty env var with fallback
$env = static function (string $key, ?string $default = null): ?string {
    $val = getenv($key);
    if ($val === false || $val === '') {
        return $default;
    }
    return $val;
};

// Paths
define('BASE_PATH', dirname(__DIR__));
define('UPLOAD_DIR', $env('UPLOAD_DIR', BASE_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'documents'));
define('SQLITE_PATH', $env('SQLITE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'repository.sqlite'));

// Database Configuration
// Supports Railway / cloud environment variables (MYSQL_URL / DATABASE_URL / MYSQLHOST...)
// and falls back to local XAMPP MySQL or SQLite ('auto').
$dbUrl = $env('MYSQL_URL') ?? $env('DATABASE_URL');
$parsedUrl = $dbUrl ? parse_url($dbUrl) : false;

$hasCloudMysqlEnv = $parsedUrl !== false
    || $env('MYSQLHOST') !== null
    || $env('DB_HOST') !== null;

define('DB_DRIVER', $env('DB_DRIVER', $hasCloudMysqlEnv ? 'mysql' : 'auto'));
define('DB_HOST', $env('DB_HOST') ?? $env('MYSQLHOST') ?? ($parsedUrl['host'] ?? '127.0.0.1'));
define('DB_PORT', (string)($env('DB_PORT') ?? $env('MYSQLPORT') ?? ($parsedUrl['port'] ?? '3306')));
define('DB_NAME', $env('DB_NAME') ?? $env('MYSQLDATABASE') ?? ($parsedUrl && !empty($parsedUrl['path']) ? ltrim($parsedUrl['path'], '/') : 'fst_repository'));
define('DB_USER', $env('DB_USER') ?? $env('MYSQLUSER') ?? ($parsedUrl && isset($parsedUrl['user']) ? urldecode($parsedUrl['user']) : 'root'));
define('DB_PASS', $env('DB_PASS') ?? $env('MYSQLPASSWORD') ?? ($parsedUrl && isset($parsedUrl['pass']) ? urldecode($parsedUrl['pass']) : ''));

// Upload Configuration
define('MAX_PDF_SIZE_BYTES', 20 * 1024 * 1024); // 20 MB
define('DOCS_PER_PAGE', 6);

// Allowed Email Domains & Demo Exemptions
// Only real active email providers (and academic .ac.id/.edu domains) may register/login,
// except the two demo accounts below.
define('DEMO_EXEMPT_EMAILS', [
    'admin@fst.ac.id',
    'dosen@fst.ac.id',
]);

define('ALLOWED_EMAIL_DOMAINS', [
    'mhs.uinjkt.ac.id',
    'uinjkt.ac.id',
    'gmail.com',
    'googlemail.com',
    'yahoo.com',
    'yahoo.co.id',
    'ymail.com',
    'rocketmail.com',
    'outlook.com',
    'hotmail.com',
    'live.com',
    'msn.com',
    'icloud.com',
    'me.com',
    'proton.me',
    'protonmail.com',
    'zoho.com',
]);

define('ALLOW_ACADEMIC_SUFFIXES', ['.ac.id', '.edu']);
define('BLOCKED_EMAIL_DOMAINS', ['fst.ac.id']);
define('SKIP_EMAIL_DNS_CHECK', ($env('SKIP_EMAIL_DNS_CHECK', '0') === '1'));

// Optional Mailer Config (Resend API or SMTP) to enable inbox verification links
define('RESEND_API_KEY', $env('RESEND_API_KEY', ''));
define('SMTP_HOST', $env('SMTP_HOST', ''));
define('SMTP_PORT', (int)($env('SMTP_PORT', '587')));
define('SMTP_USER', $env('SMTP_USER', ''));
define('SMTP_PASS', $env('SMTP_PASS', ''));
define('MAIL_FROM_EMAIL', $env('MAIL_FROM_EMAIL', $env('SMTP_USER', 'no-reply@fst-repository.local')));
define('MAIL_FROM_NAME', $env('MAIL_FROM_NAME', APP_NAME));
define('APP_URL', rtrim((string)$env('APP_URL', ''), '/'));

// OAuth 2.0 Provider (Google)
define('GOOGLE_CLIENT_ID', (string)$env('GOOGLE_CLIENT_ID', ''));
define('GOOGLE_CLIENT_SECRET', (string)$env('GOOGLE_CLIENT_SECRET', ''));

// Document Categories (Sesuai Spesifikasi Teknis)
define('DOCUMENT_CATEGORIES', [
    'Jurnal',
    'Skripsi',
    'Penelitian',
    'Artikel',
    'Laporan',
]);

// Session & Security
if (session_status() === PHP_SESSION_NONE) {
    $savePath = session_save_path();
    if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
        $fallbackSavePath = sys_get_temp_dir();
        if (!is_writable($fallbackSavePath)) {
            $fallbackSavePath = BASE_PATH . DIRECTORY_SEPARATOR . 'database' . DIRECTORY_SEPARATOR . 'sessions';
            if (!is_dir($fallbackSavePath)) {
                @mkdir($fallbackSavePath, 0775, true);
            }
        }
        session_save_path($fallbackSavePath);
    }
    ini_set('session.use_strict_mode', '1');
    session_name('fst_repo_session');
    session_start();
}
