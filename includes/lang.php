<?php
/**
 * Bilingual Language Switcher (Indonesia / English)
 */

declare(strict_types=1);

function initLanguage(): void
{
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['id', 'en'], true)) {
        $_SESSION['lang'] = $_GET['lang'];
        setcookie('fst_repo_lang', $_GET['lang'], time() + 86400 * 30, '/');
    } elseif (!isset($_SESSION['lang'])) {
        if (isset($_COOKIE['fst_repo_lang']) && in_array($_COOKIE['fst_repo_lang'], ['id', 'en'], true)) {
            $_SESSION['lang'] = $_COOKIE['fst_repo_lang'];
        } else {
            $_SESSION['lang'] = 'id';
        }
    }
}

function currentLang(): string
{
    return $_SESSION['lang'] ?? 'id';
}

function getTranslations(): array
{
    static $cache = [];
    $lang = currentLang();
    if (!isset($cache[$lang])) {
        $file = BASE_PATH . '/lang/' . $lang . '.php';
        $cache[$lang] = file_exists($file) ? require $file : require BASE_PATH . '/lang/id.php';
    }
    return $cache[$lang];
}

function t(string $key, array $replace = []): string
{
    $dict = getTranslations();
    $text = $dict[$key] ?? $key;
    foreach ($replace as $k => $v) {
        $text = str_replace(':' . $k, (string)$v, $text);
    }
    return $text;
}

function categoryLabel(string $category): string
{
    return t('cat_' . $category);
}

function prodiName(array $row): string
{
    if (currentLang() === 'en' && !empty($row['name_en'])) {
        return $row['name_en'];
    }
    return $row['name_id'] ?? ($row['prodi_name_id'] ?? '');
}

function langSwitchUrl(string $targetLang): string
{
    $params = $_GET;
    $params['lang'] = $targetLang;
    $path = strtok($_SERVER['REQUEST_URI'] ?? 'index.php', '?');
    return $path . '?' . http_build_query($params);
}

initLanguage();
