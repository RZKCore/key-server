<?php
declare(strict_types=1);

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$config = require __DIR__ . '/config.php';

function jsonResponse(array $data, int $status = 200): void {
    header('Content-Type: application/json; charset=utf-8');
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

function getDb(array $db): PDO {
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        $db['host'],
        $db['port'],
        $db['name'],
        $db['charset']
    );
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `license_logs` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `license_key` VARCHAR(128) NOT NULL,
            `action` VARCHAR(32) NOT NULL,
            `site_url` VARCHAR(255) NOT NULL DEFAULT '',
            `ip_address` VARCHAR(45) NOT NULL DEFAULT '',
            `status` VARCHAR(32) NOT NULL DEFAULT '',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_logs_created` (`created_at`),
            INDEX `idx_logs_key` (`license_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    $cols = $pdo->query("SHOW COLUMNS FROM `licenses` LIKE 'customer_name'")->fetchAll();
    if (!$cols) {
        $pdo->exec("ALTER TABLE `licenses` ADD COLUMN `customer_name` VARCHAR(128) NOT NULL DEFAULT '', ADD COLUMN `customer_email` VARCHAR(160) NOT NULL DEFAULT '', ADD COLUMN `payment_id` VARCHAR(64) NOT NULL DEFAULT ''");
    }
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `blocked_targets` (
            `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            `target` VARCHAR(255) NOT NULL UNIQUE,
            `reason` VARCHAR(255) NOT NULL DEFAULT '',
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
    return $pdo;
}

function normalizeSiteUrl(?string $url): string {
    if (!$url) {
        return 'default';
    }
    $parsed = parse_url(trim($url));
    return strtolower($parsed['host'] ?? trim($url));
}

function getClientIp(): string {
    return (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
}

function logAction(PDO $pdo, string $key, string $action, string $siteUrl, string $status): void {
    try {
        $stmt = $pdo->prepare('INSERT INTO license_logs (license_key, action, site_url, ip_address, status) VALUES (:k, :a, :s, :ip, :st)');
        $stmt->execute([
            ':k'  => substr($key, 0, 128),
            ':a'  => substr($action, 0, 32),
            ':s'  => substr($siteUrl, 0, 255),
            ':ip' => substr(getClientIp(), 0, 45),
            ':st' => substr($status, 0, 32),
        ]);
    } catch (Throwable $e) {
        // Nao interrompe a API se o log falhar
    }
}

function findLicense(PDO $pdo, string $key): ?array {
    $stmt = $pdo->prepare('SELECT * FROM licenses WHERE license_key = :key LIMIT 1');
    $stmt->execute([':key' => $key]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function countSites(PDO $pdo, int $licenseId): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM license_sites WHERE license_id = :id');
    $stmt->execute([':id' => $licenseId]);
    return (int) $stmt->fetchColumn();
}

function resolveStatus(array $license): string {
    if ($license['status'] !== 'valid') {
        return $license['status'];
    }
    if (!empty($license['expires_at']) && strtotime($license['expires_at']) < time()) {
        return 'expired';
    }
    return 'valid';
}

$action = (string) ($_REQUEST['edd_action'] ?? '');
$licenseKey = trim((string) ($_REQUEST['license'] ?? ''));
$siteUrl = normalizeSiteUrl($_REQUEST['url'] ?? null);

try {
    $pdo = getDb($config['db']);
} catch (Throwable $e) {
    jsonResponse(['license' => 'invalid', 'error' => 'db_connection_error'], 500);
}

$clientIp = getClientIp();
$blk = $pdo->prepare('SELECT id FROM blocked_targets WHERE target = :s OR target = :ip LIMIT 1');
$blk->execute([':s' => $siteUrl, ':ip' => $clientIp]);
if ($blk->fetch()) {
    logAction($pdo, $licenseKey ?: 'blocked', $action ?: 'blocked', $siteUrl, 'blocked');
    jsonResponse(['license' => 'invalid', 'error' => 'blocked'], 403);
}

if ($action === 'get_version') {
    $theme = $config['theme'] ?? ['new_version' => '2.5.5', 'url' => '', 'package' => ''];
    $packageFile = $theme['package_file'] ?? '';
    $packageUrl = $theme['package'] ?? '';

    if ($packageFile !== '' && $licenseKey !== '') {
        $lic = findLicense($pdo, $licenseKey);
        if ($lic && resolveStatus($lic) === 'valid') {
            $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
            $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
            $dir = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\');
            $packageUrl = $scheme . '://' . $host . $dir . '/index.php?edd_action=download_package&license=' . urlencode($licenseKey);
        }
    }

    $changelog = (string) ($theme['changelog'] ?? '');
    $sha256 = '';
    if ($packageFile !== '') {
        $fp = __DIR__ . '/releases/' . basename($packageFile);
        if (is_file($fp)) {
            $sha256 = hash_file('sha256', $fp) ?: '';
        }
    }
    logAction($pdo, $licenseKey ?: 'anonymous', 'get_version', $siteUrl, 'ok');
    jsonResponse([
        'new_version' => $theme['new_version'] ?? '2.5.5',
        'url'         => $theme['url'] ?? '',
        'package'     => $packageUrl,
        'sha256'      => $sha256,
        'changelog'   => $changelog,
        'sections'    => ['changelog' => nl2br(htmlspecialchars($changelog, ENT_QUOTES, 'UTF-8'))],
    ]);
}

if ($action === 'download_package') {
    if ($licenseKey === '') {
        jsonResponse(['error' => 'missing_license'], 403);
    }
    $lic = findLicense($pdo, $licenseKey);
    if (!$lic || resolveStatus($lic) !== 'valid') {
        logAction($pdo, $licenseKey, 'download_package', $siteUrl, 'denied');
        jsonResponse(['error' => 'invalid_license'], 403);
    }
    $packageFile = $config['theme']['package_file'] ?? '';
    $filePath = __DIR__ . '/releases/' . basename($packageFile);
    if ($packageFile === '' || !is_file($filePath)) {
        jsonResponse(['error' => 'package_not_found'], 404);
    }
    logAction($pdo, $licenseKey, 'download_package', $siteUrl, 'valid');
    header('Content-Type: application/zip');
    header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
    header('Content-Length: ' . filesize($filePath));
    readfile($filePath);
    exit;
}

if ($action === '' || $licenseKey === '') {
    jsonResponse(['license' => 'invalid', 'error' => 'missing_parameters'], 400);
}

$license = findLicense($pdo, $licenseKey);
if (!$license) {
    logAction($pdo, $licenseKey, $action, $siteUrl, 'invalid');
    jsonResponse([
        'license'       => 'invalid',
        'site_count'    => 0,
        'license_limit' => 0,
    ]);
}

$status = resolveStatus($license);
$licenseId = (int) $license['id'];
$limit = (int) $license['license_limit'];
$expires = $license['expires_at'] ?: 'lifetime';

if ($action === 'activate_license') {
    if ($status !== 'valid') {
        logAction($pdo, $licenseKey, $action, $siteUrl, $status);
        jsonResponse([
            'license'       => $status,
            'expires'       => $expires,
            'site_count'    => countSites($pdo, $licenseId),
            'license_limit' => $limit,
        ]);
    }

    $currentCount = countSites($pdo, $licenseId);
    $checkSite = $pdo->prepare('SELECT id FROM license_sites WHERE license_id = :id AND site_url = :url LIMIT 1');
    $checkSite->execute([':id' => $licenseId, ':url' => $siteUrl]);
    $alreadyActive = (bool) $checkSite->fetch();

    if (!$alreadyActive) {
        if ($limit > 0 && $currentCount >= $limit) {
            logAction($pdo, $licenseKey, $action, $siteUrl, 'no_activations_left');
            jsonResponse([
                'license'       => 'invalid',
                'error'         => 'no_activations_left',
                'expires'       => $expires,
                'site_count'    => $currentCount,
                'license_limit' => $limit,
            ]);
        }

        $insert = $pdo->prepare('INSERT INTO license_sites (license_id, site_url) VALUES (:id, :url)');
        $insert->execute([':id' => $licenseId, ':url' => $siteUrl]);
        $currentCount++;
    }

    logAction($pdo, $licenseKey, $action, $siteUrl, 'valid');
    jsonResponse([
        'license'       => 'valid',
        'expires'       => $expires,
        'site_count'    => $currentCount,
        'license_limit' => $limit,
    ]);
}

if ($action === 'deactivate_license') {
    $del = $pdo->prepare('DELETE FROM license_sites WHERE license_id = :id AND site_url = :url');
    $del->execute([':id' => $licenseId, ':url' => $siteUrl]);

    logAction($pdo, $licenseKey, $action, $siteUrl, 'deactivated');
    jsonResponse([
        'license'       => 'deactivated',
        'expires'       => $expires,
        'site_count'    => countSites($pdo, $licenseId),
        'license_limit' => $limit,
    ]);
}

if ($action === 'check_license') {
    $siteCount = countSites($pdo, $licenseId);
    $activationsLeft = $limit === 0 ? 'unlimited' : max(0, $limit - $siteCount);
    logAction($pdo, $licenseKey, $action, $siteUrl, $status);
    jsonResponse([
        'license'          => $status,
        'expires'          => $expires,
        'site_count'       => $siteCount,
        'license_limit'    => $limit,
        'activations_left' => $activationsLeft,
        'customer_name'    => $license['customer_name'] !== '' ? $license['customer_name'] : 'RZK Store',
        'customer_email'   => $license['customer_email'] !== '' ? $license['customer_email'] : 'suporte@rzkcine.online',
        'payment_id'       => $license['payment_id'] !== '' ? $license['payment_id'] : '#' . $licenseId,
    ]);
}

jsonResponse(['license' => 'invalid', 'error' => 'unknown_action'], 400);
