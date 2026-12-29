<?php
declare(strict_types=1);

require_once __DIR__ . '/D1Client.php';

/**
 * Send defensive HTTP security headers once per response.
 */
function sendSecurityHeaders(): void
{
    if (headers_sent()) {
        return;
    }
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('X-XSS-Protection: 1; mode=block');
}

/**
 * Detect HTTPS behind reverse proxies (e.g., Render load balancer).
 */
function isHttpsRequest(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_SSL']) === 'on') {
        return true;
    }
    return isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443;
}

/**
 * Start a session with secure cookie parameters.
 */
function startSecureSession(): void
{
    sendSecurityHeaders();
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => isHttpsRequest(),
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    if (!isset($_SESSION['bill']) || !is_array($_SESSION['bill'])) {
        $_SESSION['bill'] = [];
    }
}

/**
 * HTML output escaping helper.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Shared D1Client instance for the current request.
 */
function getDb(): D1Client
{
    static $client = null;
    if ($client === null) {
        $client = new D1Client();
    }
    return $client;
}

/**
 * Generate or return the session CSRF token.
 */
function csrfToken(): string
{
    startSecureSession();
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Verify a submitted CSRF token.
 */
function verifyCsrf(?string $token = null): bool
{
    startSecureSession();
    $submitted = $token ?? ($_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''));
    $expected = $_SESSION['csrf_token'] ?? '';
    return is_string($submitted) && is_string($expected) && $expected !== '' && hash_equals($expected, $submitted);
}

/**
 * Abort the request if CSRF verification fails.
 */
function requireCsrf(bool $json = false): void
{
    if (verifyCsrf()) {
        return;
    }
    http_response_code(403);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Invalid CSRF token.']);
    } else {
        echo '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body style="font-family:sans-serif;padding:40px;"><h2>403 Forbidden</h2><p>Invalid or expired security token. Please go back, refresh the page, and try again.</p><p><a href="index.php">Return Home</a></p></body></html>';
    }
    exit;
}

/**
 * Return the authenticated user row from D1, or null.
 *
 * @return array<string, mixed>|null
 */
function currentUser(): ?array
{
    static $cachedUser = false;
    startSecureSession();

    if ($cachedUser !== false) {
        return $cachedUser;
    }

    $userId = $_SESSION['userId'] ?? null;
    if (!is_numeric($userId) || (int) $userId <= 0) {
        $cachedUser = null;
        return null;
    }

    $user = getDb()->fetchOne(
        'SELECT id, email, name, role, pic, number, date FROM users WHERE id = ?',
        [(int) $userId]
    );

    if ($user === null) {
        unset($_SESSION['userId'], $_SESSION['userRole']);
        $cachedUser = null;
        return null;
    }

    $_SESSION['userRole'] = (string) ($user['role'] ?? 'staff');
    $cachedUser = $user;
    return $user;
}

function isLoggedIn(): bool
{
    return currentUser() !== null;
}

function isAdmin(?array $user = null): bool
{
    $u = $user ?? currentUser();
    return is_array($u) && (($u['role'] ?? '') === 'admin');
}

/**
 * Require an authenticated session (HTML redirect or 401 JSON).
 *
 * @return array<string, mixed>
 */
function requireAuth(bool $json = false): array
{
    $user = currentUser();
    if ($user !== null) {
        return $user;
    }

    if ($json) {
        http_response_code(401);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Authentication required.']);
    } else {
        header('Location: login.php');
    }
    exit;
}

/**
 * Require an authenticated admin user (HTTP 401 if unauthenticated, 403 if non-admin).
 *
 * @return array<string, mixed>
 */
function requireAdmin(bool $json = false): array
{
    $user = requireAuth($json);
    if (($user['role'] ?? '') === 'admin') {
        return $user;
    }

    http_response_code(403);
    if ($json) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'error' => 'Forbidden: Admin access required.']);
    } else {
        echo '<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body style="font-family:sans-serif;padding:40px;"><h2>403 Forbidden</h2><p>Administrator privileges are required to access this page.</p><p><a href="index.php">Back to Dashboard</a></p></body></html>';
    }
    exit;
}

/**
 * Strict allowlist validator for dynamic ?page= routing (prevents LFI).
 *
 * @param array<string, string> $allowlist
 */
function resolveAllowedPage(?string $page, array $allowlist, string $default = 'home'): string
{
    if ($page === null || $page === '') {
        return $allowlist[$default];
    }
    if (preg_match('/^[a-zA-Z0-9_-]+$/', $page) !== 1 || !array_key_exists($page, $allowlist)) {
        http_response_code(404);
        echo '<!DOCTYPE html><html><head><title>404 Not Found</title></head><body style="font-family:sans-serif;padding:40px;"><h2>404 Not Found</h2><p>Requested page is not allowed or does not exist.</p><p><a href="index.php">Return Home</a></p></body></html>';
        exit;
    }
    return $allowlist[$page];
}

/**
 * Prevent open redirects by allowing only local allowlisted targets.
 */
function safeRedirect(string $target, string $fallback = 'index.php'): string
{
    $clean = str_replace(["\r", "\n", "\0"], '', trim($target));
    if ($clean === '' || str_contains($clean, '://') || str_starts_with($clean, '//')) {
        return $fallback;
    }

    $parts = parse_url($clean);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return $fallback;
    }

    $path = basename((string) ($parts['path'] ?? ''));
    $allowedFiles = [
        'index.php',
        'inventeries.php',
        'addnew.php',
        'manageCat.php',
        'billing.php',
        'reports.php',
        'suppliers.php',
        'profile.php',
        'accountSetting.php',
        'sitesetting.php',
    ];

    if (!in_array($path, $allowedFiles, true)) {
        return $fallback;
    }

    $query = '';
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $qs);
        $safeQs = [];
        if (isset($qs['catId']) && ctype_digit((string) $qs['catId'])) {
            $safeQs['catId'] = (string) $qs['catId'];
        }
        if (isset($qs['search']) && is_string($qs['search'])) {
            $safeQs['search'] = substr(trim($qs['search']), 0, 100);
        }
        if (!empty($safeQs)) {
            $query = '?' . http_build_query($safeQs);
        }
    }

    return $path . $query;
}

/**
 * Validate and store an uploaded image safely into photo/.
 *
 * @return array{ok: bool, filename?: string, error?: string}
 */
function validateAndSaveImage(array $file, ?string $destDir = null): array
{
    $targetDir = $destDir ?? (dirname(__DIR__) . DIRECTORY_SEPARATOR . 'photo');

    if (!isset($file['error']) || is_array($file['error'])) {
        return ['ok' => false, 'error' => 'Invalid upload payload.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (error code ' . (int) $file['error'] . ').'];
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['ok' => false, 'error' => 'Invalid uploaded temporary file.'];
    }
    if ((int) ($file['size'] ?? 0) > 2 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Image size must not exceed 2 MB.'];
    }

    $allowedMime = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
    } elseif (function_exists('getimagesize')) {
        $info = @getimagesize($file['tmp_name']);
        $mime = is_array($info) ? (string) ($info['mime'] ?? '') : '';
    }

    if (!isset($allowedMime[$mime])) {
        return ['ok' => false, 'error' => 'Only JPG, PNG, GIF, or WEBP images are allowed.'];
    }

    if (!is_dir($targetDir) && !@mkdir($targetDir, 0755, true)) {
        return ['ok' => false, 'error' => 'Upload directory is not available.'];
    }

    $filename = 'upload_' . bin2hex(random_bytes(8)) . '.' . $allowedMime[$mime];
    $destPath = rtrim($targetDir, DIRECTORY_SEPARATOR . '/') . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded image.'];
    }

    return ['ok' => true, 'filename' => $filename];
}
