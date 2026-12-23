<?php
/* =====================================================================
 * SkillSwap - shared helper functions
 * ---------------------------------------------------------------------
 * 1. Output escaping
 * 2. Sessions, redirects and route guard
 * 3. Text cleaning
 * 4. Server-side validation (regular expressions)
 * 5. Small view helpers
 * 6. JSON and XML responses
 *
 * The validation rules in section 4 are the server-side half of the
 * "validates user input both client-side and server-side" requirement.
 * The client-side half lives in js/validation.js and uses the same rules.
 * ===================================================================== */

require_once __DIR__ . '/config.php';

/* ---------------------------------------------------------------------
 * 1. Output escaping
 * ------------------------------------------------------------------- */

/**
 * Escape a value for HTML output. Every echo of user data goes through
 * this function, which is what stops stored XSS.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/* ---------------------------------------------------------------------
 * 2. Sessions, redirects and route guard
 * ------------------------------------------------------------------- */

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'path'     => '/',
    ]);
    session_start();
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Only allow "page.php" or "page.php?something" as a post-login target,
 * so ?next= can never send the student to another website.
 */
function safe_next(string $target): string
{
    if ($target === '') {
        return '';
    }
    return preg_match('/^[a-z]+\.php(\?[A-Za-z0-9=&%_.\-]*)?$/', $target) === 1 ? $target : '';
}

/** The current page address, used to come back after login. */
function current_location(): string
{
    $page = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
    $query = (string) ($_SERVER['QUERY_STRING'] ?? '');
    return $query === '' ? $page : $page . '?' . $query;
}

/** One short message that survives a redirect. */
function flash_set(string $key, string $message): void
{
    start_session();
    $_SESSION['flash'][$key] = $message;
}

function flash_get(string $key): string
{
    start_session();
    $message = (string) ($_SESSION['flash'][$key] ?? '');
    unset($_SESSION['flash'][$key]);
    return $message;
}

/* ---------------------------------------------------------------------
 * 3. Text cleaning
 * ------------------------------------------------------------------- */

/** Single-line text: trim, collapse runs of spaces, cut to $max characters. */
function clean_text($value, int $max = 0): string
{
    $text = preg_replace('/\s+/u', ' ', (string) $value) ?? '';
    $text = trim($text);
    return $max > 0 ? mb_substr($text, 0, $max) : $text;
}

/** Multi-line text (bio, message): keep line breaks, drop control characters. */
function clean_multiline($value, int $max = 0): string
{
    $text = str_replace(["\r\n", "\r"], "\n", (string) $value);
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
    $text = trim($text);
    return $max > 0 ? mb_substr($text, 0, $max) : $text;
}

/* ---------------------------------------------------------------------
 * 4. Server-side validation
 *    Every function returns NULL when the value is valid, or a short,
 *    friendly message that the page can show next to the field.
 * ------------------------------------------------------------------- */

function check_name(string $name): ?string
{
    if ($name === '') {
        return 'Please enter your full name.';
    }
    if (mb_strlen($name) < 2) {
        return 'Your name needs at least 2 characters.';
    }
    if (mb_strlen($name) > LIMIT_NAME) {
        return 'Your name can be at most ' . LIMIT_NAME . ' characters.';
    }
    if (preg_match('/^[\p{L}\p{M}][\p{L}\p{M}\' .\-]*$/u', $name) !== 1) {
        return 'Use letters, spaces, apostrophes, dots and hyphens only.';
    }
    return null;
}

function check_email(string $email): ?string
{
    if ($email === '') {
        return 'Please enter your e-mail address.';
    }
    if (mb_strlen($email) > 120) {
        return 'This e-mail address is too long.';
    }
    if (preg_match('/^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$/', $email) !== 1
        || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        return 'Please enter a valid e-mail address, for example name@ejust.edu.eg';
    }
    return null;
}

function check_password(string $password): ?string
{
    if (mb_strlen($password) < 8) {
        return 'Password must be at least 8 characters.';
    }
    if (mb_strlen($password) > 72) {
        return 'Password must be at most 72 characters.';
    }
    if (preg_match('/[A-Za-z]/', $password) !== 1 || preg_match('/\d/', $password) !== 1) {
        return 'Password must contain letters and numbers.';
    }
    return null;
}

function check_skill(string $skill): ?string
{
    if ($skill === '') {
        return 'Please type a skill first.';
    }
    if (mb_strlen($skill) > LIMIT_SKILL) {
        return 'A skill name can be at most ' . LIMIT_SKILL . ' characters.';
    }
    if (preg_match('/^[\p{L}\p{N}][\p{L}\p{N} +#&.\'\-\/()]*$/u', $skill) !== 1) {
        return 'A skill name cannot contain symbols like < > @ = %';
    }
    return null;
}

/** Empty is allowed (the link is optional); anything else must be http(s). */
function check_url(string $url): ?string
{
    if ($url === '') {
        return null;
    }
    if (mb_strlen($url) > LIMIT_URL) {
        return 'The link is too long (' . LIMIT_URL . ' characters maximum).';
    }
    if (preg_match('#^https?://[^\s<>"]+$#i', $url) !== 1) {
        return 'The link must start with http:// or https://';
    }
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return 'Please enter a valid web address.';
    }
    return null;
}

function check_message(string $message): ?string
{
    if (mb_strlen($message) > LIMIT_MESSAGE) {
        return 'The message can be at most ' . LIMIT_MESSAGE . ' characters.';
    }
    return null;
}

function check_major(string $major): ?string
{
    if (mb_strlen($major) > LIMIT_MAJOR) {
        return 'The major can be at most ' . LIMIT_MAJOR . ' characters.';
    }
    if ($major !== '' && preg_match('/^[\p{L}\p{M}\p{N}][\p{L}\p{M}\p{N}\' .&,\-\/]*$/u', $major) !== 1) {
        return 'Use letters, numbers, spaces, & , . - / only.';
    }
    return null;
}

function check_teaching_pref(string $pref): ?string
{
    return in_array($pref, TEACHING_PREFS, true) ? null : 'Please choose a teaching preference.';
}

function check_resource_type(string $type): ?string
{
    return in_array($type, RESOURCE_TYPES, true) ? null : 'Please choose a resource type.';
}

function check_resource_title(string $title): ?string
{
    if ($title === '') {
        return 'Please give the resource a title.';
    }
    if (mb_strlen($title) > LIMIT_RESOURCE_TITLE) {
        return 'The title can be at most ' . LIMIT_RESOURCE_TITLE . ' characters.';
    }
    return null;
}

/* ---------------------------------------------------------------------
 * 5. Small view helpers
 * ------------------------------------------------------------------- */

/** Error paragraph printed under a form field. */
function field_error(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<p class="field-error" id="' . e($key) . '-error">' . e($errors[$key]) . '</p>'
        : '';
}

/** aria-invalid attribute for a form field that failed validation. */
function field_invalid(array $errors, string $key): string
{
    return isset($errors[$key]) ? ' aria-invalid="true"' : '';
}

function initials(string $name): string
{
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $letters = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $letters .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    return $letters !== '' ? $letters : '?';
}

function format_date(string $datetime): string
{
    $time = strtotime($datetime);
    return $time === false ? '' : date('j M Y', $time);
}

function pref_label(string $pref): string
{
    $labels = [
        'one-on-one' => 'One-on-one teaching',
        'resources'  => 'Resource sharing',
        'both'       => 'One-on-one teaching and resource sharing',
    ];
    return $labels[$pref] ?? '';
}

/* ---------------------------------------------------------------------
 * 6. JSON and XML responses (the two AJAX formats)
 * ------------------------------------------------------------------- */

/**
 * Send a JSON response and stop.
 *
 * Text is sent as it is stored: the JavaScript inserts it with
 * textContent, so escaping happens in the browser, not in the payload.
 * HTML responses use e() instead (see section 1).
 */
function json_out(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Send an XML response and stop. DOMDocument escapes every value. */
function xml_out(DOMDocument $document): void
{
    header('Content-Type: application/xml; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo $document->saveXML();
    exit;
}

/** Read a JSON request body (used by the fetch() calls). */
function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/* ---------------------------------------------------------------------
 * 7. Last-resort error page
 *    If the database is not reachable (for example database.sql has not
 *    been imported yet) the visitor gets a readable message instead of a
 *    PHP stack trace. The technical detail is never printed, so no query
 *    or password can leak into the page.
 * ------------------------------------------------------------------- */
set_exception_handler(static function (Throwable $error): void {
    $isApi = strpos((string) ($_SERVER['REQUEST_URI'] ?? ''), '/api/') !== false;
    $message = $error instanceof PDOException
        ? db_error_message($error)
        : 'Something went wrong while loading this page. Please try again.';

    http_response_code(500);

    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => $message]);
        return;
    }

    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8">'
        . '<meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<title>SkillSwap - setup problem</title>'
        . '<link rel="stylesheet" href="css/style.css"></head>'
        . '<body data-auth="guest"><main class="container">'
        . '<div class="page-header"><h1>SkillSwap needs a quick fix</h1></div>'
        . '<div class="card"><p>' . e($message) . '</p>'
        . '<p class="muted small">The setup steps are in README.md: start Apache and MySQL in XAMPP, '
        . 'import database.sql in phpMyAdmin, then reload this page.</p>'
        . '<p><a class="btn" href="index.php">Try again</a></p></div>'
        . '</main></body></html>';
});
