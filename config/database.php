<?php
/**
 * Database Connection Factory (PDO - MySQL & SQLite Auto Support)
 */

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Returns a singleton PDO database connection.
 */
function getDB(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $driver = DB_DRIVER;

    if ($driver === 'mysql' || ($driver === 'auto' && extension_loaded('pdo_mysql'))) {
        try {
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
                PDO::ATTR_TIMEOUT            => 5,
            ]);
            initializeMysqlIfNeeded($pdo);
            ensureUsersVerificationColumns($pdo, 'mysql');
            return $pdo;
        } catch (PDOException $e) {
            if ($driver === 'mysql') {
                die('Database connection failed (MySQL): ' . htmlspecialchars($e->getMessage()));
            }
            // Fall through to SQLite when DB_DRIVER === 'auto'
        }
    }

    if (!extension_loaded('pdo_sqlite')) {
        die('Neither MySQL connection nor SQLite PDO extension is available.');
    }

    $needsInit = !file_exists(SQLITE_PATH) || filesize(SQLITE_PATH) === 0;
    $pdo = new PDO('sqlite:' . SQLITE_PATH, null, null, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON;');

    if ($needsInit) {
        $schemaSql = file_get_contents(BASE_PATH . '/database/schema_sqlite.sql');
        if ($schemaSql !== false) {
            $pdo->exec($schemaSql);
        }
    }

    // Seed sample documents & PDFs on first run if empty
    $count = (int)$pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
    if ($count === 0) {
        $seedFile = BASE_PATH . '/database/seed_documents.php';
        if (file_exists($seedFile)) {
            require_once $seedFile;
            if (function_exists('seedSampleDocuments')) {
                seedSampleDocuments($pdo);
            }
        }
    }

    ensureUsersVerificationColumns($pdo, 'sqlite');

    return $pdo;
}

/**
 * Automatically creates MySQL tables and seeds demo data when connecting to an empty database.
 */
function initializeMysqlIfNeeded(PDO $pdo): void
{
    $hasTables = (bool)$pdo->query("SHOW TABLES LIKE 'documents'")->fetchColumn();
    if (!$hasTables) {
        $schemaPath = BASE_PATH . '/database/schema.sql';
        $schemaSql = is_file($schemaPath) ? file_get_contents($schemaPath) : false;
        if ($schemaSql !== false) {
            // Strip SQL line comments
            $lines = preg_split('/\r\n|\r|\n/', $schemaSql) ?: [];
            $cleanLines = array_filter($lines, static fn(string $line): bool => !str_starts_with(ltrim($line), '--'));
            $statements = array_filter(array_map('trim', explode(';', implode("\n", $cleanLines))));
            foreach ($statements as $stmt) {
                if (preg_match('/^(CREATE\s+DATABASE|USE)\b/i', $stmt)) {
                    continue;
                }
                $pdo->exec($stmt);
            }
        }
    }

    $count = (int)$pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn();
    if ($count === 0) {
        $seedFile = BASE_PATH . '/database/seed_documents.php';
        if (file_exists($seedFile)) {
            require_once $seedFile;
            if (function_exists('seedSampleDocuments')) {
                seedSampleDocuments($pdo);
            }
        }
    }
}

/**
 * Ensures email verification columns exist on users table without breaking existing databases.
 */
function ensureUsersVerificationColumns(PDO $pdo, string $driver): void
{
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    if ($driver === 'mysql') {
        $cols = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
        if (!in_array('email_verified_at', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at DATETIME NULL DEFAULT NULL AFTER is_active');
            $pdo->exec('UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL');
        }
        if (!in_array('verification_token', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN verification_token VARCHAR(100) NULL DEFAULT NULL AFTER email_verified_at');
        }
        if (!in_array('oauth_provider', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN oauth_provider VARCHAR(30) NULL DEFAULT NULL AFTER verification_token');
        }
        if (!in_array('oauth_subject', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN oauth_subject VARCHAR(191) NULL DEFAULT NULL AFTER oauth_provider');
        }
        if (!in_array('study_program_id', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN study_program_id INT UNSIGNED NULL DEFAULT NULL AFTER nim_nidn');
        }
        if (!in_array('has_password', $cols, true)) {
            $pdo->exec('ALTER TABLE users ADD COLUMN has_password TINYINT(1) NOT NULL DEFAULT 1 AFTER password_hash');
            $pdo->exec('UPDATE users SET has_password = 0 WHERE oauth_provider IS NOT NULL');
        }
        return;
    }

    $cols = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    if (!in_array('email_verified_at', $cols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT NULL');
        $pdo->exec('UPDATE users SET email_verified_at = created_at WHERE email_verified_at IS NULL');
    }
    if (!in_array('verification_token', $cols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN verification_token TEXT NULL');
    }
    if (!in_array('oauth_provider', $cols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN oauth_provider TEXT NULL');
    }
    if (!in_array('oauth_subject', $cols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN oauth_subject TEXT NULL');
    }
    if (!in_array('study_program_id', $cols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN study_program_id INTEGER NULL');
    }
    if (!in_array('has_password', $cols, true)) {
        $pdo->exec('ALTER TABLE users ADD COLUMN has_password INTEGER NOT NULL DEFAULT 1');
        $pdo->exec('UPDATE users SET has_password = 0 WHERE oauth_provider IS NOT NULL');
    }
}

/**
 * Returns the active PDO driver name ('mysql' or 'sqlite').
 */
function getDbDriverName(): string
{
    return (string)getDB()->getAttribute(PDO::ATTR_DRIVER_NAME);
}
