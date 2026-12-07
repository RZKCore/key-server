<?php
declare(strict_types=1);

$isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

$configFile = __DIR__ . '/config.php';
if (!file_exists($configFile)) {
    header('Location: install.php');
    exit;
}

$config = require $configFile;

function saveConfig(string $path, array $cfg): void {
    $content = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export($cfg, true) . ";\n";
    $written = file_put_contents($path, $content, LOCK_EX);
    if ($written !== strlen($content)) {
        throw new RuntimeException('Não foi possível salvar a configuração do servidor.');
    }
    if (DIRECTORY_SEPARATOR !== '\\') {
        @chmod($path, 0600);
    }
}

function verifyAdminPassword(string $input, array $cfg): bool {
    if (!empty($cfg['admin_pass_hash'])) {
        return password_verify($input, (string) $cfg['admin_pass_hash']);
    }
    // Keep existing installations working until their administrator changes
    // the legacy password in the security settings.
    $plain = (string) ($cfg['admin_pass'] ?? 'admin123');
    return hash_equals($plain, $input);
}

function updateKeyServerFromZip(ZipArchive $zip, string $destination): int {
    $root = realpath($destination);
    if ($root === false || $zip->numFiles > 500) {
        throw new RuntimeException('Invalid update package.');
    }

    $entries = [];
    $totalSize = 0;
    $protected = ['config.php', 'install.lock'];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $rawName = $zip->getNameIndex($i);
        if ($rawName === false) {
            throw new RuntimeException('Invalid archive entry.');
        }
        $name = str_replace('\\', '/', $rawName);
        $isDirectory = str_ends_with($name, '/');
        if (str_starts_with($name, 'key-server/')) {
            $name = substr($name, strlen('key-server/'));
        }
        if ($name === '' && $isDirectory) {
            continue;
        }
        if ($name === '' || str_contains($name, "\0") || str_starts_with($name, '/') || preg_match('~(^|/)\.{1,2}(/|$)|^[A-Za-z]:|:~', $name)) {
            throw new RuntimeException('Unsafe archive path.');
        }

        $segments = explode('/', rtrim($name, '/'));
        if (in_array('.git', array_map('strtolower', $segments), true)) {
            throw new RuntimeException('Git metadata is not allowed in update packages.');
        }
        if ($isDirectory) {
            continue;
        }

        $normalizedName = strtolower($name);
        if (in_array($normalizedName, $protected, true) || str_starts_with($normalizedName, 'releases/')) {
            continue;
        }

        $opsys = 0;
        $attributes = 0;
        if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === ZipArchive::OPSYS_UNIX) {
            $fileType = ($attributes >> 16) & 0170000;
            if ($fileType === 0120000) {
                throw new RuntimeException('Symbolic links are not allowed in update packages.');
            }
        }

        $stat = $zip->statIndex($i);
        $size = is_array($stat) ? (int) ($stat['size'] ?? -1) : -1;
        if ($size < 0 || $size > 16777216 || ($totalSize + $size) > 134217728) {
            throw new RuntimeException('Update package exceeds size limits.');
        }
        $totalSize += $size;
        $entries[] = ['index' => $i, 'name' => $name];
    }

    $rootPrefix = rtrim(str_replace('\\', '/', $root), '/') . '/';
    $updated = 0;
    foreach ($entries as $entry) {
        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $entry['name']);
        $targetDir = dirname($target);
        if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true) && !is_dir($targetDir)) {
            throw new RuntimeException('Could not create update directory.');
        }
        $realDir = realpath($targetDir);
        $realDirNormalized = $realDir === false ? '' : rtrim(str_replace('\\', '/', $realDir), '/') . '/';
        $insideRoot = DIRECTORY_SEPARATOR === '\\'
            ? strncasecmp($realDirNormalized, $rootPrefix, strlen($rootPrefix)) === 0
            : strncmp($realDirNormalized, $rootPrefix, strlen($rootPrefix)) === 0;
        if (!$insideRoot || is_link($target)) {
            throw new RuntimeException('Update path escapes the server directory.');
        }

        $content = $zip->getFromIndex($entry['index']);
        if ($content === false) {
            throw new RuntimeException('Could not read update file.');
        }
        $temporaryFile = tempnam($realDir, '.key-server-update-');
        if ($temporaryFile === false) {
            throw new RuntimeException('Could not create temporary update file.');
        }
        $written = file_put_contents($temporaryFile, $content, LOCK_EX);
        if ($written !== strlen($content) || !rename($temporaryFile, $target)) {
            @unlink($temporaryFile);
            throw new RuntimeException('Could not install update file.');
        }
        if (DIRECTORY_SEPARATOR !== '\\') {
            @chmod($target, 0644);
        }
        $updated++;
    }
    return $updated;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['csrf_token'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['logout'])) {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('CSRF token inválido.');
    }
    $_SESSION = [];
    $cookie = session_get_cookie_params();
    setcookie(session_name(), '', [
        'expires' => time() - 42000,
        'path' => $cookie['path'],
        'domain' => $cookie['domain'],
        'secure' => $cookie['secure'],
        'httponly' => $cookie['httponly'],
        'samesite' => $cookie['samesite'] ?? 'Lax',
    ]);
    session_destroy();
    header('Location: admin.php');
    exit;
}

$loginError = '';
$attempts = (int) ($_SESSION['login_attempts'] ?? 0);
$lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_pass'])) {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        $loginError = 'Sessão expirada. Atualize a página e tente novamente.';
    } elseif ($lockedUntil > time()) {
        $wait = $lockedUntil - time();
        $loginError = "Muitas tentativas. Aguarde {$wait}s.";
    } elseif (verifyAdminPassword((string) $_POST['login_pass'], $config)) {
        session_regenerate_id(true);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['doo_admin'] = true;
        $_SESSION['force_password_change'] = empty($config['admin_pass_hash']);
        $_SESSION['login_attempts'] = 0;
        $_SESSION['login_locked_until'] = 0;
        header('Location: ' . (!empty($_SESSION['force_password_change']) ? 'admin.php?tab=security' : 'admin.php'));
        exit;
    } else {
        $attempts++;
        $_SESSION['login_attempts'] = $attempts;
        if ($attempts >= 5) {
            $_SESSION['login_locked_until'] = time() + 300;
            $loginError = 'Muitas tentativas incorretas. Bloqueado por 5 minutos.';
        } else {
            $loginError = "Senha incorreta ({$attempts}/5).";
        }
    }
}

if (empty($_SESSION['doo_admin'])): ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dooplay Key Server — Login</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 28px; width: 100%; max-width: 360px; }
        h1 { margin: 0 0 16px; font-size: 18px; }
        input { width: 100%; padding: 10px; margin-bottom: 12px; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #f8fafc; box-sizing: border-box; }
        button { width: 100%; padding: 10px; border: 0; border-radius: 8px; background: #3b82f6; color: #fff; font-weight: 600; cursor: pointer; }
        .err { color: #fca5a5; font-size: 13px; margin-bottom: 10px; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Painel de Keys</h1>
        <?php if ($loginError): ?><div class="err"><?= htmlspecialchars($loginError, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <input type="password" name="login_pass" placeholder="Senha do painel" required>
            <button type="submit">Entrar</button>
        </form>
    </div>
</body>
</html>
<?php exit; endif;

$db = $config['db'];
$dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
try {
    $pdo = new PDO($dsn, $db['user'], $db['pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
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
} catch (Throwable $e) {
    die('<pre style="color:#f87171;background:#0f172a;padding:20px;">Erro no banco: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>');
}

if (empty($_SESSION['force_password_change']) && isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="dooplay-keys-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Key', 'Status', 'Limite', 'Expira', 'Cliente', 'Email', 'Pagamento']);
    foreach ($pdo->query('SELECT license_key, status, license_limit, expires_at, customer_name, customer_email, payment_id FROM licenses ORDER BY id DESC') as $r) {
        fputcsv($out, $r);
    }
    fclose($out);
    exit;
}

$flash = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        die('CSRF token inválido.');
    }
    $act = $_POST['action'] ?? '';
    if (!empty($_SESSION['force_password_change']) && $act !== 'save_security') {
        $_SESSION['flash'] = 'Defina uma nova senha do painel antes de continuar.';
        header('Location: admin.php?tab=security');
        exit;
    }
    if ($act === 'create') {
        $key = trim($_POST['license_key'] ?? '');
        if ($key === '') {
            $key = 'DOO-' . strtoupper(bin2hex(random_bytes(4))) . '-' . strtoupper(bin2hex(random_bytes(4)));
        }
        $limit = max(0, (int) ($_POST['license_limit'] ?? 1));
        $expires = trim($_POST['expires_at'] ?? '');
        $expiresVal = $expires !== '' ? $expires . ' 23:59:59' : null;
        $cName = trim((string) ($_POST['customer_name'] ?? ''));
        $cEmail = trim((string) ($_POST['customer_email'] ?? ''));
        $pId = trim((string) ($_POST['payment_id'] ?? ''));
        $stmt = $pdo->prepare('INSERT INTO licenses (license_key, status, license_limit, expires_at, customer_name, customer_email, payment_id) VALUES (:k, "valid", :l, :e, :cn, :ce, :pid)');
        $stmt->execute([':k' => $key, ':l' => $limit, ':e' => $expiresVal, ':cn' => $cName, ':ce' => $cEmail, ':pid' => $pId]);
        $flash = "Key {$key} criada.";
    } elseif ($act === 'edit') {
        $id = (int) ($_POST['id'] ?? 0);
        $limit = max(0, (int) ($_POST['license_limit'] ?? 1));
        $expires = trim($_POST['expires_at'] ?? '');
        $expiresVal = $expires !== '' ? $expires . ' 23:59:59' : null;
        $stmt = $pdo->prepare('UPDATE licenses SET license_limit = :l, expires_at = :e WHERE id = :id');
        $stmt->execute([':l' => $limit, ':e' => $expiresVal, ':id' => $id]);
        $flash = 'Key atualizada.';
    } elseif ($act === 'toggle') {
        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = ($_POST['status'] ?? 'valid') === 'valid' ? 'disabled' : 'valid';
        $stmt = $pdo->prepare('UPDATE licenses SET status = :s WHERE id = :id');
        $stmt->execute([':s' => $newStatus, ':id' => $id]);
    } elseif ($act === 'delete') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM licenses WHERE id = :id');
        $stmt->execute([':id' => $id]);
    } elseif ($act === 'bulk') {
        $ids = array_filter(array_map('intval', (array) ($_POST['ids'] ?? [])));
        $bulkAct = $_POST['bulk_action'] ?? '';
        if ($ids && in_array($bulkAct, ['enable', 'disable', 'delete'], true)) {
            $in = implode(',', $ids);
            if ($bulkAct === 'delete') {
                $pdo->exec("DELETE FROM licenses WHERE id IN ({$in})");
            } else {
                $st = $bulkAct === 'enable' ? 'valid' : 'disabled';
                $pdo->exec("UPDATE licenses SET status = '{$st}' WHERE id IN ({$in})");
            }
            $flash = 'Ação em lote aplicada em ' . count($ids) . ' key(s).';
        }
    } elseif ($act === 'add_block') {
        $target = strtolower(trim((string) ($_POST['target'] ?? '')));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        if ($target !== '') {
            $stmt = $pdo->prepare('INSERT IGNORE INTO blocked_targets (target, reason) VALUES (:t, :r)');
            $stmt->execute([':t' => $target, ':r' => $reason]);
            $flash = "Bloqueio adicionado: {$target}";
        }
    } elseif ($act === 'del_block') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM blocked_targets WHERE id = :id');
        $stmt->execute([':id' => $id]);
        $flash = 'Bloqueio removido.';
    } elseif ($act === 'clean_logs') {
        $pdo->exec('DELETE FROM license_logs WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)');
        $flash = 'Logs com mais de 30 dias foram removidos.';
    } elseif ($act === 'unlink_site') {
        $siteId = (int) ($_POST['site_id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM license_sites WHERE id = :id');
        $stmt->execute([':id' => $siteId]);
        $flash = 'Domínio desvinculado.';
    } elseif ($act === 'save_theme') {
        $config['theme']['new_version'] = trim((string) ($_POST['new_version'] ?? '2.5.5'));
        $config['theme']['url'] = trim((string) ($_POST['theme_url'] ?? ''));
        $config['theme']['changelog'] = trim((string) ($_POST['changelog'] ?? ''));
        $dir = __DIR__ . '/releases';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        if (!empty($_POST['existing_zip'])) {
            $config['theme']['package_file'] = basename((string) $_POST['existing_zip']);
        }
        if (isset($_FILES['theme_zip']) && $_FILES['theme_zip']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['theme_zip']['error'] !== UPLOAD_ERR_OK) {
                $flash = 'Erro no upload do ZIP (código ' . (int) $_FILES['theme_zip']['error'] . '). Se o arquivo for maior que o limite do PHP, envie via FTP para key-server/releases/ e selecione abaixo.';
            } elseif (is_uploaded_file($_FILES['theme_zip']['tmp_name'])) {
                $fileName = 'dooplay-' . preg_replace('/[^a-zA-Z0-9._-]/', '', $config['theme']['new_version']) . '.zip';
                if (move_uploaded_file($_FILES['theme_zip']['tmp_name'], $dir . '/' . $fileName)) {
                    $config['theme']['package_file'] = $fileName;
                    $flash = 'Atualização salva com sucesso!';
                }
            }
        } else {
            $flash = 'Configurações do tema salvas.';
        }
        saveConfig($configFile, $config);
    } elseif ($act === 'save_security') {
        $newPass = trim((string) ($_POST['new_pass'] ?? ''));
        $newPassConfirm = (string) ($_POST['new_pass_confirm'] ?? '');
        if (!empty($_SESSION['force_password_change']) && $newPass === '') {
            $flash = 'Defina uma nova senha para continuar. Nenhuma alteração foi salva.';
        } elseif ($newPass !== '' && strlen($newPass) < 12) {
            $flash = 'A senha do painel deve ter pelo menos 12 caracteres. Nenhuma alteração foi salva.';
        } elseif ($newPass !== '' && !hash_equals($newPass, $newPassConfirm)) {
            $flash = 'As senhas do painel não conferem. Nenhuma alteração foi salva.';
        } else {
            if ($newPass !== '') {
                $config['admin_pass_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
                unset($config['admin_pass']);
            }
            if (empty($config['api_token'])) {
                $config['api_token'] = bin2hex(random_bytes(32));
            }
            if (!empty($_POST['regen_token'])) {
                $config['api_token'] = bin2hex(random_bytes(32));
            }
            saveConfig($configFile, $config);
            if ($newPass !== '') {
                unset($_SESSION['force_password_change']);
            }
            $flash = 'Segurança atualizada.';
        }
    } elseif ($act === 'update_server') {
        if (!class_exists('ZipArchive')) {
            $flash = 'Extensão ZipArchive não habilitada no PHP.';
        } elseif (!empty($_FILES['server_zip']['tmp_name']) && is_uploaded_file($_FILES['server_zip']['tmp_name'])) {
            $zip = new ZipArchive();
            if ($zip->open($_FILES['server_zip']['tmp_name']) === true) {
                try {
                    $updated = updateKeyServerFromZip($zip, __DIR__);
                    $flash = "Servidor atualizado ({$updated} arquivos). Configuração e pacotes publicados foram preservados.";
                } catch (Throwable $e) {
                    error_log('Dooplay Key Server update failed: ' . $e->getMessage());
                    $flash = 'Pacote de atualização inválido ou não foi possível aplicá-lo.';
                } finally {
                    $zip->close();
                }
            } else {
                $flash = 'Não foi possível abrir o arquivo .zip.';
            }
        } else {
            $flash = 'Selecione um arquivo .zip válido.';
        }
    }
    if ($flash !== '') {
        $_SESSION['flash'] = $flash;
    }
    $tab = $_POST['tab'] ?? 'keys';
    header('Location: admin.php?tab=' . urlencode($tab));
    exit;
}

$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);
$tab = !empty($_SESSION['force_password_change']) ? 'security' : ($_GET['tab'] ?? 'keys');
$search = trim((string) ($_GET['q'] ?? ''));

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(status = 'valid' AND (expires_at IS NULL OR expires_at > NOW())) AS active,
        SUM(status != 'valid' OR (expires_at IS NOT NULL AND expires_at <= NOW())) AS inactive
    FROM licenses
")->fetch();
$totalSites = (int) $pdo->query('SELECT COUNT(*) FROM license_sites')->fetchColumn();

$where = '';
$params = [];
if ($search !== '') {
    $where = 'WHERE l.license_key LIKE :q OR s.site_url LIKE :q';
    $params[':q'] = '%' . $search . '%';
}

$stmt = $pdo->prepare("
    SELECT l.*, COUNT(DISTINCT s.id) AS site_count
    FROM licenses l
    LEFT JOIN license_sites s ON s.license_id = l.id
    {$where}
    GROUP BY l.id
    ORDER BY l.id DESC
");
$stmt->execute($params);
$licenses = $stmt->fetchAll();

$sitesByLicense = [];
foreach ($pdo->query('SELECT * FROM license_sites ORDER BY id DESC')->fetchAll() as $s) {
    $sitesByLicense[(int) $s['license_id']][] = $s;
}

$logs = [];
if ($tab === 'logs') {
    try {
        $logs = $pdo->query('SELECT * FROM license_logs ORDER BY id DESC LIMIT 100')->fetchAll();
    } catch (Throwable $e) {
        $logs = [];
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dooplay Key Server — Admin</title>
    <style>
        body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 24px; }
        .wrap { max-width: 1080px; margin: 0 auto; }
        .top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; }
        .nav { display: flex; gap: 10px; margin-bottom: 18px; }
        .nav a { padding: 8px 14px; border-radius: 8px; background: #1e293b; color: #cbd5e1; text-decoration: none; font-size: 14px; border: 1px solid #334155; }
        .nav a.active { background: #3b82f6; color: #fff; border-color: #3b82f6; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 18px; }
        .stat { background: #1e293b; border: 1px solid #334155; border-radius: 10px; padding: 14px; }
        .stat small { color: #94a3b8; display: block; font-size: 12px; }
        .stat strong { font-size: 22px; color: #f8fafc; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 20px; margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 10px; align-items: end; }
        label { display: block; font-size: 12px; color: #94a3b8; margin-bottom: 4px; }
        input { width: 100%; padding: 8px 10px; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #f8fafc; box-sizing: border-box; }
        button { padding: 8px 12px; border: 0; border-radius: 8px; background: #3b82f6; color: #fff; font-weight: 600; cursor: pointer; font-size: 13px; }
        button.warn { background: #f59e0b; color: #0f172a; }
        button.del { background: #ef4444; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { text-align: left; padding: 10px 8px; border-bottom: 1px solid #334155; vertical-align: top; }
        .badge { padding: 3px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; }
        .valid { background: #14532d; color: #86efac; }
        .disabled, .expired, .inactive { background: #7f1d1d; color: #fca5a5; }
        .flash { background: #14532d; color: #bbf7d0; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .site-pill { display: inline-flex; align-items: center; gap: 6px; background: #0f172a; border: 1px solid #334155; padding: 2px 8px; border-radius: 6px; margin: 2px 4px 2px 0; font-size: 12px; }
    </style>
</head>
<body>
<div class="wrap">
    <div class="top">
        <h1>Dooplay Key Server</h1>
        <form method="post" style="display:inline;margin:0;">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" name="logout" value="1" style="background:none;border:0;color:#94a3b8;padding:0;cursor:pointer;">Sair</button>
        </form>
    </div>

    <div class="nav">
        <a href="?tab=keys" class="<?= $tab === 'keys' ? 'active' : '' ?>">Keys</a>
        <a href="?tab=theme" class="<?= $tab === 'theme' ? 'active' : '' ?>">Atualização do Tema</a>
        <a href="?tab=logs" class="<?= $tab === 'logs' ? 'active' : '' ?>">Logs</a>
        <a href="?tab=blacklist" class="<?= $tab === 'blacklist' ? 'active' : '' ?>">Blacklist</a>
        <a href="?tab=security" class="<?= $tab === 'security' ? 'active' : '' ?>">Segurança & API</a>
        <a href="?tab=server_update" class="<?= $tab === 'server_update' ? 'active' : '' ?>">Atualizar Servidor</a>
    </div>

    <?php if ($flash): ?><div class="flash"><?= htmlspecialchars($flash, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if (empty($config['admin_pass_hash'])): ?>
        <div class="flash">Este painel ainda usa a senha de instalação antiga. Defina uma nova senha com pelo menos 12 caracteres na aba Segurança &amp; API.</div>
    <?php endif; ?>

    <div class="stats">
        <div class="stat"><small>Total de Keys</small><strong><?= (int) $stats['total'] ?></strong></div>
        <div class="stat"><small>Keys Ativas</small><strong><?= (int) $stats['active'] ?></strong></div>
        <div class="stat"><small>Inativas / Expiradas</small><strong><?= (int) $stats['inactive'] ?></strong></div>
        <div class="stat"><small>Sites Ativados</small><strong><?= $totalSites ?></strong></div>
    </div>

    <?php if ($tab === 'keys'): ?>
        <div class="card">
            <form method="post" class="grid">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="tab" value="keys">
                <div>
                    <label>Key (vazio = gerar automática)</label>
                    <input type="text" name="license_key" placeholder="DOO-XXXX-XXXX">
                </div>
                <div>
                    <label>Limite de sites (0 = ∞)</label>
                    <input type="number" name="license_limit" value="1" min="0">
                </div>
                <div>
                    <label>Expira em (opcional)</label>
                    <input type="date" name="expires_at">
                </div>
                <div>
                    <label>Nome do Cliente</label>
                    <input type="text" name="customer_name" placeholder="João Silva">
                </div>
                <div>
                    <label>E-mail do Cliente</label>
                    <input type="email" name="customer_email" placeholder="cliente@email.com">
                </div>
                <div>
                    <label>ID Pagamento</label>
                    <input type="text" name="payment_id" placeholder="#12345">
                </div>
                <button type="submit">Criar Key</button>
            </form>
        </div>

        <div class="card">
            <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;gap:8px;">
                <form method="get" style="display:flex;gap:8px;flex:1;">
                    <input type="hidden" name="tab" value="keys">
                    <input type="text" name="q" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>" placeholder="Buscar por key ou domínio...">
                    <button type="submit">Buscar</button>
                </form>
                <a href="?export=csv" style="padding:8px 14px;border-radius:8px;background:#10b981;color:#fff;text-decoration:none;font-size:13px;font-weight:600;">Exportar CSV</a>
            </div>
            <?php
            $chartDays = [];
            $chartOk = [];
            $chartFail = [];
            try {
                $rows7 = $pdo->query("
                    SELECT DATE(created_at) AS d,
                           SUM(status = 'valid') AS ok_cnt,
                           SUM(status != 'valid') AS fail_cnt
                    FROM license_logs
                    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                    GROUP BY DATE(created_at)
                    ORDER BY d ASC
                ")->fetchAll();
                foreach ($rows7 as $r7) {
                    $chartDays[] = $r7['d'];
                    $chartOk[] = (int) $r7['ok_cnt'];
                    $chartFail[] = (int) $r7['fail_cnt'];
                }
            } catch (Throwable $e) {}
            if ($chartDays): ?>
                <div style="margin-bottom:18px;max-height:200px;">
                    <canvas id="rzkChart" height="70"></canvas>
                </div>
                <script src="https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"></script>
                <script>
                    new Chart(document.getElementById('rzkChart'), {
                        type: 'line',
                        data: {
                            labels: <?= json_encode($chartDays) ?>,
                            datasets: [
                                { label: 'Válidas', data: <?= json_encode($chartOk) ?>, borderColor: '#22c55e', tension: 0.3 },
                                { label: 'Inválidas/Bloqueadas', data: <?= json_encode($chartFail) ?>, borderColor: '#ef4444', tension: 0.3 }
                            ]
                        },
                        options: { plugins: { legend: { labels: { color: '#cbd5e1' } } }, scales: { x: { ticks: { color: '#94a3b8' } }, y: { ticks: { color: '#94a3b8' } } } }
                    });
                </script>
            <?php endif; ?>
            <form method="post" id="bulkForm" style="display:flex;gap:8px;margin-bottom:12px;align-items:center;">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="bulk">
                <input type="hidden" name="tab" value="keys">
                <select name="bulk_action" style="padding:7px 10px;border-radius:8px;border:1px solid #334155;background:#0f172a;color:#f8fafc;">
                    <option value="">Ações em lote...</option>
                    <option value="enable">Ativar selecionadas</option>
                    <option value="disable">Desativar selecionadas</option>
                    <option value="delete">Excluir selecionadas</option>
                </select>
                <button type="submit" onclick="return confirm('Aplicar ação em lote nas keys selecionadas?');">Aplicar</button>
            </form>
            <table>
                <thead>
                    <tr>
                        <th style="width:28px;"><input type="checkbox" onclick="document.querySelectorAll('.bulk-cb').forEach(c=>c.checked=this.checked);" style="width:auto;"></th>
                        <th>Key & Domínios</th>
                        <th>Status</th>
                        <th>Limite / Expira</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($licenses as $row): $lid = (int) $row['id']; ?>
                    <tr>
                        <td><input type="checkbox" class="bulk-cb" form="bulkForm" name="ids[]" value="<?= $lid ?>" style="width:auto;"></td>
                        <td>
                            <code><?= htmlspecialchars($row['license_key'], ENT_QUOTES, 'UTF-8') ?></code>
                            <div style="margin-top:6px;">
                                <?php foreach ($sitesByLicense[$lid] ?? [] as $site): ?>
                                    <span class="site-pill">
                                        <?= htmlspecialchars($site['site_url'], ENT_QUOTES, 'UTF-8') ?>
                                        <form method="post" style="margin:0;display:inline;">
                                            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                            <input type="hidden" name="action" value="unlink_site">
                                            <input type="hidden" name="site_id" value="<?= (int) $site['id'] ?>">
                                            <button type="submit" style="background:none;color:#f87171;padding:0;font-size:12px;" title="Desvincular">×</button>
                                        </form>
                                    </span>
                                <?php endforeach; ?>
                            </div>
                        </td>
                        <td><span class="badge <?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
                        <td>
                            <form method="post" style="display:flex;gap:6px;align-items:center;">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= $lid ?>">
                                <input type="number" name="license_limit" value="<?= (int) $row['license_limit'] ?>" min="0" style="width:64px;">
                                <input type="date" name="expires_at" value="<?= $row['expires_at'] ? substr($row['expires_at'], 0, 10) : '' ?>" style="width:135px;">
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td style="display:flex;gap:6px;">
                            <form method="post" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <input type="hidden" name="action" value="toggle">
                                <input type="hidden" name="id" value="<?= $lid ?>">
                                <input type="hidden" name="status" value="<?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="warn"><?= $row['status'] === 'valid' ? 'Desativar' : 'Ativar' ?></button>
                            </form>
                            <form method="post" style="margin:0;" onsubmit="return confirm('Excluir esta key?');">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= $lid ?>">
                                <button type="submit" class="del">Excluir</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'theme'): ?>
        <div class="card">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="save_theme">
                <input type="hidden" name="tab" value="theme">
                <label>Versão Atual do Tema</label>
                <input type="text" name="new_version" value="<?= htmlspecialchars($config['theme']['new_version'] ?? '2.5.5', ENT_QUOTES, 'UTF-8') ?>" style="margin-bottom:12px;">
                <label>URL do Tema</label>
                <input type="url" name="theme_url" value="<?= htmlspecialchars($config['theme']['url'] ?? '', ENT_QUOTES, 'UTF-8') ?>" style="margin-bottom:12px;">
                <label>Changelog (novidades desta versão)</label>
                <textarea name="changelog" rows="5" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #334155;background:#0f172a;color:#f8fafc;margin-bottom:12px;box-sizing:border-box;" placeholder="- Correções de bugs&#10;- Novas funcionalidades"><?= htmlspecialchars($config['theme']['changelog'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                <label>Upload do pacote (.zip) — atual: <code><?= htmlspecialchars($config['theme']['package_file'] ?? 'nenhum', ENT_QUOTES, 'UTF-8') ?></code></label>
                <input type="file" name="theme_zip" accept=".zip" style="margin-bottom:12px;">
                <?php
                $releaseZips = glob(__DIR__ . '/releases/*.zip') ?: [];
                if ($releaseZips):
                ?>
                    <label>Ou selecionar .zip já enviado para <code>key-server/releases/</code></label>
                    <select name="existing_zip" style="width:100%;padding:8px 10px;border-radius:8px;border:1px solid #334155;background:#0f172a;color:#f8fafc;margin-bottom:14px;">
                        <option value="">-- Manter atual --</option>
                        <?php foreach ($releaseZips as $z): $bn = basename($z); ?>
                            <option value="<?= htmlspecialchars($bn, ENT_QUOTES, 'UTF-8') ?>" <?= ($config['theme']['package_file'] ?? '') === $bn ? 'selected' : '' ?>><?= htmlspecialchars($bn, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                <?php endif; ?>
                <button type="submit">Salvar Atualização</button>
            </form>
        </div>

    <?php elseif ($tab === 'logs'): ?>
        <div class="card">
            <form method="post" style="margin-bottom:14px;">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="clean_logs">
                <input type="hidden" name="tab" value="logs">
                <button type="submit" class="warn" onclick="return confirm('Remover logs com mais de 30 dias?');">Limpar logs (+30 dias)</button>
            </form>
            <table>
                <thead><tr><th>Data</th><th>Ação</th><th>Key</th><th>Site</th><th>IP</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td><?= htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($log['action'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><code><?= htmlspecialchars($log['license_key'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= htmlspecialchars($log['site_url'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($log['ip_address'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($log['status'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'blacklist'):
        $blocks = $pdo->query('SELECT * FROM blocked_targets ORDER BY id DESC')->fetchAll();
    ?>
        <div class="card">
            <form method="post" style="display:grid;grid-template-columns:1fr 2fr auto;gap:10px;align-items:end;margin-bottom:18px;">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="add_block">
                <input type="hidden" name="tab" value="blacklist">
                <div>
                    <label>IP ou Domínio</label>
                    <input type="text" name="target" placeholder="sitepirata.com ou 1.2.3.4" required>
                </div>
                <div>
                    <label>Motivo (opcional)</label>
                    <input type="text" name="reason" placeholder="Uso indevido / Pirataria">
                </div>
                <button type="submit" class="del">Bloquear</button>
            </form>
            <table>
                <thead><tr><th>Alvo</th><th>Motivo</th><th>Data</th><th>Ação</th></tr></thead>
                <tbody>
                <?php foreach ($blocks as $b): ?>
                    <tr>
                        <td><code><?= htmlspecialchars($b['target'], ENT_QUOTES, 'UTF-8') ?></code></td>
                        <td><?= htmlspecialchars($b['reason'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($b['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <form method="post" style="margin:0;">
                                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                                <input type="hidden" name="action" value="del_block">
                                <input type="hidden" name="tab" value="blacklist">
                                <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
                                <button type="submit">Desbloquear</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($tab === 'security'): ?>
        <div class="card">
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="save_security">
                <input type="hidden" name="tab" value="security">
                <label>Nova senha do painel (mínimo 12 caracteres; vazio mantém a atual)</label>
                <input type="password" name="new_pass" minlength="12" autocomplete="new-password" style="margin-bottom:14px;">
                <label>Confirme a nova senha</label>
                <input type="password" name="new_pass_confirm" minlength="12" autocomplete="new-password" style="margin-bottom:14px;">
                <label>API Token (para <code>api_admin.php</code>)</label>
                <input type="text" readonly value="<?= htmlspecialchars($config['api_token'] ?? 'Não gerado ainda', ENT_QUOTES, 'UTF-8') ?>" style="margin-bottom:10px;">
                <label style="display:flex;align-items:center;gap:8px;margin-bottom:14px;">
                    <input type="checkbox" name="regen_token" value="1" style="width:auto;"> Gerar novo API Token
                </label>
                <button type="submit">Salvar Segurança</button>
            </form>
        </div>
    <?php elseif ($tab === 'server_update'): ?>
        <div class="card">
            <form method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="action" value="update_server">
                <input type="hidden" name="tab" value="server_update">
                <label>Enviar pacote de atualização do Key Server (.zip)</label>
                <p style="font-size:13px;color:#94a3b8;margin-top:0;">Atualiza os arquivos do servidor sem apagar <code>config.php</code>, <code>install.lock</code>, banco de dados ou <code>releases/</code>.</p>
                <input type="file" name="server_zip" accept=".zip" required style="margin-bottom:14px;">
                <button type="submit">Atualizar Servidor Agora</button>
            </form>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
