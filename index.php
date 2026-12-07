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

function requestString(string $key): ?string {
    if (!array_key_exists($key, $_REQUEST)) {
        return null;
    }
    $value = $_REQUEST[$key];
    return is_string($value) || is_int($value) ? trim((string) $value) : '';
}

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
    if ($url === null) {
        return 'default';
    }
    $url = trim($url);
    if ($url === '' || strlen($url) > 2048) {
        return '';
    }
    $hasScheme = preg_match('~^[A-Za-z][A-Za-z0-9+.-]*://~', $url) === 1;
    $parsed = parse_url($hasScheme ? $url : '//' . $url);
    if (!is_array($parsed) || empty($parsed['host'])) {
        return '';
    }
    if (isset($parsed['scheme']) && !in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) {
        return '';
    }
    if (isset($parsed['user']) || isset($parsed['pass'])) {
        return '';
    }

    $host = strtolower(rtrim(trim((string) $parsed['host'], '[]'), '.'));
    $isIpv6 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false;
    $isIpv4 = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false;
    $isDomain = preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/D', $host) === 1;
    if (!$isIpv6 && !$isIpv4 && !$isDomain) {
        return '';
    }

    $normalized = $isIpv6 ? '[' . $host . ']' : $host;
    if (isset($parsed['port'])) {
        $port = (int) $parsed['port'];
        if ($port < 1 || $port > 65535) {
            return '';
        }
        $normalized .= ':' . $port;
    }
    return strlen($normalized) <= 255 ? $normalized : '';
}

function ipMatchesRange(string $ip, string $range): bool {
    $parts = explode('/', trim($range), 2);
    $address = inet_pton($parts[0]);
    $candidate = inet_pton($ip);
    if ($address === false || $candidate === false || strlen($address) !== strlen($candidate)) {
        return false;
    }
    if (!isset($parts[1])) {
        return hash_equals($address, $candidate);
    }

    $bits = filter_var($parts[1], FILTER_VALIDATE_INT);
    $maxBits = strlen($address) * 8;
    if ($bits === false || $bits < 0 || $bits > $maxBits) {
        return false;
    }
    $wholeBytes = intdiv($bits, 8);
    $remainingBits = $bits % 8;
    if ($wholeBytes > 0 && substr($address, 0, $wholeBytes) !== substr($candidate, 0, $wholeBytes)) {
        return false;
    }
    if ($remainingBits === 0) {
        return true;
    }
    $mask = (0xFF << (8 - $remainingBits)) & 0xFF;
    return (ord($address[$wholeBytes]) & $mask) === (ord($candidate[$wholeBytes]) & $mask);
}

function getClientIp(array $config): string {
    $remoteAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    if (filter_var($remoteAddress, FILTER_VALIDATE_IP) === false) {
        return '';
    }
    $trustedProxies = $config['trusted_proxies'] ?? [];
    if (!is_array($trustedProxies)) {
        return $remoteAddress;
    }
    foreach ($trustedProxies as $trustedProxy) {
        if (is_string($trustedProxy) && ipMatchesRange($remoteAddress, $trustedProxy)) {
            $forwardedAddress = (string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? '');
            if (filter_var($forwardedAddress, FILTER_VALIDATE_IP) !== false) {
                return $forwardedAddress;
            }
            break;
        }
    }
    return $remoteAddress;
}

function logAction(PDO $pdo, string $key, string $action, string $siteUrl, string $status, string $clientIp): void {
    try {
        $stmt = $pdo->prepare('INSERT INTO license_logs (license_key, action, site_url, ip_address, status) VALUES (:k, :a, :s, :ip, :st)');
        $stmt->execute([
            ':k'  => substr($key, 0, 128),
            ':a'  => substr($action, 0, 32),
            ':s'  => substr($siteUrl, 0, 255),
            ':ip' => substr($clientIp, 0, 45),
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

$action = requestString('edd_action') ?? '';
$licenseKey = requestString('license') ?? '';
$siteUrl = normalizeSiteUrl(requestString('url'));
if ($siteUrl === '') {
    jsonResponse(['license' => 'invalid', 'error' => 'invalid_site_url'], 400);
}
if (strlen($licenseKey) > 128) {
    jsonResponse(['license' => 'invalid', 'error' => 'invalid_license_key'], 400);
}

try {
    $pdo = getDb($config['db']);
} catch (Throwable $e) {
    jsonResponse(['license' => 'invalid', 'error' => 'db_connection_error'], 500);
}

$clientIp = getClientIp($config);
$blk = $pdo->prepare('SELECT id FROM blocked_targets WHERE target = :s OR target = :ip LIMIT 1');
$blk->execute([':s' => $siteUrl, ':ip' => $clientIp]);
if ($blk->fetch()) {
    logAction($pdo, $licenseKey ?: 'blocked', $action ?: 'blocked', $siteUrl, 'blocked', $clientIp);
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
    logAction($pdo, $licenseKey ?: 'anonymous', 'get_version', $siteUrl, 'ok', $clientIp);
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
        logAction($pdo, $licenseKey, 'download_package', $siteUrl, 'denied', $clientIp);
        jsonResponse(['error' => 'invalid_license'], 403);
    }
    $packageFile = $config['theme']['package_file'] ?? '';
    $filePath = __DIR__ . '/releases/' . basename($packageFile);
    if ($packageFile === '' || !is_file($filePath)) {
        jsonResponse(['error' => 'package_not_found'], 404);
    }
    logAction($pdo, $licenseKey, 'download_package', $siteUrl, 'valid', $clientIp);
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
    logAction($pdo, $licenseKey, $action, $siteUrl, 'invalid', $clientIp);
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
    try {
        $pdo->beginTransaction();
        $lockLicense = $pdo->prepare('SELECT status, license_limit, expires_at FROM licenses WHERE id = :id FOR UPDATE');
        $lockLicense->execute([':id' => $licenseId]);
        $lockedLicense = $lockLicense->fetch();
        if (!$lockedLicense) {
            $pdo->rollBack();
            logAction($pdo, $licenseKey, $action, $siteUrl, 'invalid', $clientIp);
            jsonResponse(['license' => 'invalid', 'site_count' => 0, 'license_limit' => 0]);
        }

        $activationStatus = resolveStatus($lockedLicense);
        $activationLimit = (int) $lockedLicense['license_limit'];
        $activationExpires = $lockedLicense['expires_at'] ?: 'lifetime';
        $currentCount = countSites($pdo, $licenseId);

        if ($activationStatus !== 'valid') {
            $pdo->commit();
            logAction($pdo, $licenseKey, $action, $siteUrl, $activationStatus, $clientIp);
            jsonResponse([
                'license'       => $activationStatus,
                'expires'       => $activationExpires,
                'site_count'    => $currentCount,
                'license_limit' => $activationLimit,
            ]);
        }

        $checkSite = $pdo->prepare('SELECT id FROM license_sites WHERE license_id = :id AND site_url = :url LIMIT 1');
        $checkSite->execute([':id' => $licenseId, ':url' => $siteUrl]);
        $alreadyActive = (bool) $checkSite->fetch();

        if (!$alreadyActive && $activationLimit > 0 && $currentCount >= $activationLimit) {
            $pdo->commit();
            logAction($pdo, $licenseKey, $action, $siteUrl, 'no_activations_left', $clientIp);
            jsonResponse([
                'license'       => 'invalid',
                'error'         => 'no_activations_left',
                'expires'       => $activationExpires,
                'site_count'    => $currentCount,
                'license_limit' => $activationLimit,
            ]);
        }

        if (!$alreadyActive) {
            $insert = $pdo->prepare('INSERT INTO license_sites (license_id, site_url) VALUES (:id, :url)');
            $insert->execute([':id' => $licenseId, ':url' => $siteUrl]);
            $currentCount++;
        }

        $pdo->commit();
        logAction($pdo, $licenseKey, $action, $siteUrl, 'valid', $clientIp);
        jsonResponse([
            'license'       => 'valid',
            'expires'       => $activationExpires,
            'site_count'    => $currentCount,
            'license_limit' => $activationLimit,
        ]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Dooplay Key Server activation failed: ' . $e->getMessage());
        jsonResponse(['license' => 'invalid', 'error' => 'activation_error'], 500);
    }
}

if ($action === 'deactivate_license') {
    $del = $pdo->prepare('DELETE FROM license_sites WHERE license_id = :id AND site_url = :url');
    $del->execute([':id' => $licenseId, ':url' => $siteUrl]);

    logAction($pdo, $licenseKey, $action, $siteUrl, 'deactivated', $clientIp);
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
    logAction($pdo, $licenseKey, $action, $siteUrl, $status, $clientIp);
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
