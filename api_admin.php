<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function apiResponse(array $data, int $status = 200): void {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function apiInteger($value, int $default): ?int {
    if ($value === null) {
        return $default;
    }
    if (!is_int($value) && !is_string($value)) {
        return null;
    }
    $parsed = filter_var($value, FILTER_VALIDATE_INT);
    return $parsed === false ? null : (int) $parsed;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    apiResponse(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

$config = require __DIR__ . '/config.php';
$expectedToken = (string) ($config['api_token'] ?? '');
$authHeader = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $matches) || $expectedToken === '' || !hash_equals($expectedToken, trim($matches[1]))) {
    apiResponse(['ok' => false, 'error' => 'unauthorized'], 401);
}

$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
$contentLength = filter_var($_SERVER['CONTENT_LENGTH'] ?? null, FILTER_VALIDATE_INT);
if ($contentLength !== false && $contentLength !== null && $contentLength > 16384) {
    apiResponse(['ok' => false, 'error' => 'request_too_large'], 413);
}
if (str_contains($contentType, 'application/json')) {
    $rawBody = file_get_contents('php://input', false, null, 0, 16385);
    if ($rawBody === false || strlen($rawBody) > 16384) {
        apiResponse(['ok' => false, 'error' => 'request_too_large'], 413);
    }
    $input = json_decode($rawBody, true);
    if (!is_array($input) || json_last_error() !== JSON_ERROR_NONE) {
        apiResponse(['ok' => false, 'error' => 'invalid_json'], 400);
    }
} else {
    $input = $_POST;
}

$action = $input['action'] ?? null;
if (!is_string($action)) {
    apiResponse(['ok' => false, 'error' => 'missing_action'], 400);
}
if (!in_array($action, ['create', 'renew', 'disable', 'enable'], true)) {
    apiResponse(['ok' => false, 'error' => 'unknown_action'], 400);
}

$db = $config['db'] ?? [];
try {
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (Throwable $e) {
    error_log('Dooplay Key Server admin API database error: ' . $e->getMessage());
    apiResponse(['ok' => false, 'error' => 'database_unavailable'], 503);
}

if ($action === 'create') {
    $key = $input['license_key'] ?? '';
    if (!is_string($key)) {
        apiResponse(['ok' => false, 'error' => 'invalid_license_key'], 400);
    }
    $key = trim($key);
    if ($key === '') {
        $key = 'DOO-' . strtoupper(bin2hex(random_bytes(16)));
    }
    if (strlen($key) > 128 || preg_match('/[\x00-\x1F\x7F]/', $key)) {
        apiResponse(['ok' => false, 'error' => 'invalid_license_key'], 400);
    }

    $limit = apiInteger($input['license_limit'] ?? null, 1);
    $days = apiInteger($input['days'] ?? null, 0);
    if ($limit === null || $limit < 0 || $days === null || $days < 0 || $days > 36500) {
        apiResponse(['ok' => false, 'error' => 'invalid_license_settings'], 400);
    }
    $expiresAt = $days > 0 ? date('Y-m-d 23:59:59', strtotime('+' . $days . ' days')) : null;

    try {
        $stmt = $pdo->prepare('INSERT INTO licenses (license_key, status, license_limit, expires_at) VALUES (:k, "valid", :l, :e)');
        $stmt->execute([':k' => $key, ':l' => $limit, ':e' => $expiresAt]);
    } catch (PDOException $e) {
        if ($e->getCode() === '23000') {
            apiResponse(['ok' => false, 'error' => 'license_key_exists'], 409);
        }
        error_log('Dooplay Key Server license creation failed: ' . $e->getMessage());
        apiResponse(['ok' => false, 'error' => 'license_creation_failed'], 500);
    }

    apiResponse(['ok' => true, 'license_key' => $key, 'license_limit' => $limit, 'expires_at' => $expiresAt]);
}

$key = $input['license_key'] ?? null;
if ($key === null || (is_string($key) && trim($key) === '')) {
    apiResponse(['ok' => false, 'error' => 'missing_license_key'], 400);
}
if (!is_string($key) || strlen(trim($key)) > 128 || preg_match('/[\x00-\x1F\x7F]/', $key)) {
    apiResponse(['ok' => false, 'error' => 'invalid_license_key'], 400);
}
$key = trim($key);

$find = $pdo->prepare('SELECT id FROM licenses WHERE license_key = :k LIMIT 1');
$find->execute([':k' => $key]);
$licenseId = $find->fetchColumn();
if ($licenseId === false) {
    apiResponse(['ok' => false, 'error' => 'license_not_found'], 404);
}

if ($action === 'renew') {
    $days = apiInteger($input['days'] ?? null, 30);
    if ($days === null || $days < 1 || $days > 36500) {
        apiResponse(['ok' => false, 'error' => 'invalid_days'], 400);
    }
    $expiresAt = date('Y-m-d 23:59:59', strtotime('+' . $days . ' days'));
    $stmt = $pdo->prepare('UPDATE licenses SET status = "valid", expires_at = :e WHERE id = :id');
    $stmt->execute([':e' => $expiresAt, ':id' => (int) $licenseId]);
    apiResponse(['ok' => true, 'license_key' => $key, 'expires_at' => $expiresAt]);
}

if ($action === 'disable' || $action === 'enable') {
    $status = $action === 'enable' ? 'valid' : 'disabled';
    $stmt = $pdo->prepare('UPDATE licenses SET status = :s WHERE id = :id');
    $stmt->execute([':s' => $status, ':id' => (int) $licenseId]);
    apiResponse(['ok' => true, 'license_key' => $key, 'status' => $status]);
}

apiResponse(['ok' => false, 'error' => 'unknown_action'], 400);
