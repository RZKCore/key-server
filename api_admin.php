<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$config = require __DIR__ . '/config.php';
$expectedToken = (string) ($config['api_token'] ?? '');

$authHeader = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
if (!preg_match('/^Bearer\s+(.+)$/i', $authHeader, $m) || $expectedToken === '' || !hash_equals($expectedToken, trim($m[1]))) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'unauthorized']);
    exit;
}

$input = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
$action = (string) ($input['action'] ?? '');

$db = $config['db'];
$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
$pdo = new PDO($dsn, $db['user'], $db['pass'], [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

if ($action === 'create') {
    $key = trim((string) ($input['license_key'] ?? ''));
    if ($key === '') {
        $key = 'DOO-' . strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4)));
    }
    $limit = max(0, (int) ($input['license_limit'] ?? 1));
    $days = (int) ($input['days'] ?? 0);
    $expiresAt = $days > 0 ? date('Y-m-d 23:59:59', strtotime("+{$days} days")) : null;

    $stmt = $pdo->prepare('INSERT INTO licenses (license_key, status, license_limit, expires_at) VALUES (:k, "valid", :l, :e)');
    $stmt->execute([':k' => $key, ':l' => $limit, ':e' => $expiresAt]);

    echo json_encode(['ok' => true, 'license_key' => $key, 'license_limit' => $limit, 'expires_at' => $expiresAt]);
    exit;
}

$key = trim((string) ($input['license_key'] ?? ''));
if ($key === '') {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'missing_license_key']);
    exit;
}

if ($action === 'renew') {
    $days = max(1, (int) ($input['days'] ?? 30));
    $expiresAt = date('Y-m-d 23:59:59', strtotime("+{$days} days"));
    $stmt = $pdo->prepare('UPDATE licenses SET status = "valid", expires_at = :e WHERE license_key = :k');
    $stmt->execute([':e' => $expiresAt, ':k' => $key]);
    echo json_encode(['ok' => true, 'license_key' => $key, 'expires_at' => $expiresAt]);
    exit;
}

if ($action === 'disable' || $action === 'enable') {
    $status = $action === 'enable' ? 'valid' : 'disabled';
    $stmt = $pdo->prepare('UPDATE licenses SET status = :s WHERE license_key = :k');
    $stmt->execute([':s' => $status, ':k' => $key]);
    echo json_encode(['ok' => true, 'license_key' => $key, 'status' => $status]);
    exit;
}

http_response_code(400);
echo json_encode(['ok' => false, 'error' => 'unknown_action']);
