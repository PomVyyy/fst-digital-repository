<?php
/**
 * Shared Utility Functions, PDF Upload Handler, History & Pagination Helpers
 */

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function formatFileSize(int $bytes): string
{
    if ($bytes < 1024) {
        return $bytes . ' B';
    }
    if ($bytes < 1024 * 1024) {
        return number_format($bytes / 1024, 1) . ' KB';
    }
    return number_format($bytes / (1024 * 1024), 2) . ' MB';
}

function formatDate(string $datetime): string
{
    $ts = strtotime($datetime);
    if ($ts === false) {
        return $datetime;
    }
    return date('d M Y, H:i', $ts);
}

function getStudyPrograms(): array
{
    return getDB()->query('SELECT id, code, name_id, name_en FROM study_programs ORDER BY name_id ASC')->fetchAll();
}

function getAvailableYears(): array
{
    return getDB()->query('SELECT DISTINCT publication_year FROM documents ORDER BY publication_year DESC')->fetchAll(PDO::FETCH_COLUMN);
}

function categoryBadgeClass(string $category): string
{
    return match ($category) {
        'Jurnal' => 'badge-jurnal',
        'Skripsi' => 'badge-skripsi',
        'Penelitian' => 'badge-penelitian',
        'Artikel' => 'badge-artikel',
        'Laporan' => 'badge-laporan',
        default => 'badge-default',
    };
}

/**
 * Validates and saves an uploaded PDF file securely to uploads/documents/.
 * Returns ['ok' => true, 'file_name' => ..., 'original_name' => ..., 'file_size' => ...]
 * or ['ok' => false, 'error' => ...]
 */
function handlePdfUpload(array $file): array
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        $msg = currentLang() === 'en'
            ? 'Please choose a valid PDF file to upload.'
            : 'Silakan pilih berkas PDF yang valid untuk diunggah.';
        return ['ok' => false, 'error' => $msg];
    }

    if ((int)$file['size'] <= 0 || (int)$file['size'] > MAX_PDF_SIZE_BYTES) {
        $msg = currentLang() === 'en'
            ? 'PDF file size must be between 1 byte and 20 MB.'
            : 'Ukuran berkas PDF harus antara 1 byte hingga 20 MB.';
        return ['ok' => false, 'error' => $msg];
    }

    $originalName = basename((string)$file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        $msg = currentLang() === 'en'
            ? 'Only PDF (.pdf) files are allowed.'
            : 'Hanya berkas berformat PDF (.pdf) yang diperbolehkan.';
        return ['ok' => false, 'error' => $msg];
    }

    // Verify PDF magic header (%PDF-)
    $fh = fopen($file['tmp_name'], 'rb');
    $magic = $fh ? fread($fh, 5) : '';
    if ($fh) {
        fclose($fh);
    }
    if ($magic !== '%PDF-') {
        $msg = currentLang() === 'en'
            ? 'Invalid PDF file content (missing %PDF header).'
            : 'Isi berkas bukan PDF yang valid.';
        return ['ok' => false, 'error' => $msg];
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0775, true);
    }

    $storedName = 'doc_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.pdf';
    $destPath = UPLOAD_DIR . DIRECTORY_SEPARATOR . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        $msg = currentLang() === 'en'
            ? 'Failed to store uploaded PDF file on server.'
            : 'Gagal menyimpan berkas PDF ke server.';
        return ['ok' => false, 'error' => $msg];
    }

    return [
        'ok' => true,
        'file_name' => $storedName,
        'original_name' => $originalName,
        'file_size' => (int)$file['size'],
    ];
}

function deleteDocumentFile(string $fileName): void
{
    $safeName = basename($fileName);
    if ($safeName === '') {
        return;
    }
    $path = UPLOAD_DIR . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($path)) {
        @unlink($path);
    }
}

/**
 * Records or updates user's reading history in a MySQL & SQLite compatible way.
 */
function recordReadingHistory(int $userId, int $documentId, string $actionType = 'view'): void
{
    $allowed = ['view', 'preview', 'download'];
    if (!in_array($actionType, $allowed, true)) {
        $actionType = 'view';
    }

    $pdo = getDB();
    $now = date('Y-m-d H:i:s');

    $check = $pdo->prepare('SELECT id, access_count FROM reading_history WHERE user_id = ? AND document_id = ? LIMIT 1');
    $check->execute([$userId, $documentId]);
    $existing = $check->fetch();

    if ($existing) {
        $upd = $pdo->prepare('UPDATE reading_history SET action_type = ?, access_count = ?, last_accessed_at = ? WHERE id = ?');
        $upd->execute([$actionType, (int)$existing['access_count'] + 1, $now, (int)$existing['id']]);
    } else {
        $ins = $pdo->prepare('INSERT INTO reading_history (user_id, document_id, action_type, access_count, last_accessed_at) VALUES (?, ?, ?, 1, ?)');
        $ins->execute([$userId, $documentId, $actionType, $now]);
    }
}

function buildPaginationUrl(int $page): string
{
    $params = $_GET;
    $params['page'] = $page;
    return 'index.php?' . http_build_query($params);
}

function renderStars(float $avgRating): string
{
    $full = (int)floor($avgRating);
    $half = ($avgRating - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    $html = '<span class="stars-inline" aria-label="Rating ' . number_format($avgRating, 1) . ' / 5">';
    for ($i = 0; $i < $full; $i++) {
        $html .= '<span class="star filled">&#9733;</span>';
    }
    if ($half) {
        $html .= '<span class="star half">&#9733;</span>';
    }
    for ($i = 0; $i < $empty; $i++) {
        $html .= '<span class="star empty">&#9733;</span>';
    }
    $html .= '</span>';
    return $html;
}

function isDemoExemptEmail(string $email): bool
{
    return in_array(strtolower(trim($email)), DEMO_EXEMPT_EMAILS, true);
}

function isAllowedEmailDomain(string $domain): bool
{
    $domain = strtolower(trim($domain));
    if ($domain === '' || in_array($domain, BLOCKED_EMAIL_DOMAINS, true)) {
        return false;
    }
    foreach (BLOCKED_EMAIL_DOMAINS as $blocked) {
        if (str_ends_with($domain, '.' . $blocked)) {
            return false;
        }
    }
    if (in_array($domain, ALLOWED_EMAIL_DOMAINS, true)) {
        return true;
    }
    foreach (ALLOW_ACADEMIC_SUFFIXES as $suffix) {
        if (str_ends_with($domain, $suffix) && strlen($domain) > strlen($suffix)) {
            return true;
        }
    }
    return false;
}

/**
 * Checks via DNS whether a domain has active MX mail servers.
 */
function hasActiveMailServer(string $domain): bool
{
    $domain = strtolower(trim($domain));
    if ($domain === '') {
        return false;
    }
    if (SKIP_EMAIL_DNS_CHECK) {
        return true;
    }

    $mxHosts = [];
    if (@getmxrr($domain, $mxHosts) && !empty($mxHosts)) {
        foreach ($mxHosts as $host) {
            $h = trim((string)$host, " .\t\n\r\0\x0B");
            if ($h !== '' && $h !== 'localhost' && $h !== '0.0.0.0') {
                return true;
            }
        }
    }

    return @checkdnsrr($domain, 'MX');
}

/**
 * Validates email format, allowed provider/domain whitelist, and active MX server.
 * Exempts configured demo accounts (admin & dosen).
 */
function validateEmailEligibility(string $email, bool $checkDns = true): array
{
    $normalized = strtolower(trim($email));
    $isEn = function_exists('currentLang') && currentLang() === 'en';

    if ($normalized === '' || !filter_var($normalized, FILTER_VALIDATE_EMAIL)) {
        return [
            'ok' => false,
            'is_demo' => false,
            'domain' => '',
            'mx_active' => null,
            'error' => $isEn ? 'Please enter a valid email address.' : 'Format email tidak valid.',
        ];
    }

    if (isDemoExemptEmail($normalized)) {
        $parts = explode('@', $normalized, 2);
        return [
            'ok' => true,
            'is_demo' => true,
            'domain' => $parts[1] ?? '',
            'mx_active' => null,
            'error' => '',
        ];
    }

    $parts = explode('@', $normalized, 2);
    $domain = $parts[1] ?? '';

    if (!isAllowedEmailDomain($domain)) {
        return [
            'ok' => false,
            'is_demo' => false,
            'domain' => $domain,
            'mx_active' => null,
            'error' => $isEn
                ? 'Please use an active official/personal email (@mhs.uinjkt.ac.id, @uinjkt.ac.id, @gmail.com, @yahoo.com, @outlook.com, @icloud.com, @proton.me, or an active .ac.id/.edu domain).'
                : 'Gunakan email aktif yang valid (@mhs.uinjkt.ac.id, @uinjkt.ac.id, @gmail.com, @yahoo.com, @outlook.com, @icloud.com, @proton.me, atau domain .ac.id/.edu aktif).',
        ];
    }

    $mxActive = $checkDns ? hasActiveMailServer($domain) : true;
    if (!$mxActive) {
        return [
            'ok' => false,
            'is_demo' => false,
            'domain' => $domain,
            'mx_active' => false,
            'error' => $isEn
                ? "The email domain @$domain does not appear to have an active mail server (MX)."
                : "Domain email @$domain tidak terdeteksi memiliki server email (MX) yang aktif.",
        ];
    }

    return [
        'ok' => true,
        'is_demo' => false,
        'domain' => $domain,
        'mx_active' => $mxActive,
        'error' => '',
    ];
}
