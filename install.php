<?php
declare(strict_types=1);

$lockFile = __DIR__ . '/install.lock';
$configFile = __DIR__ . '/config.php';

if (file_exists($lockFile) || file_exists($configFile)) {
    http_response_code(403);
    die('<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Instalador Bloqueado</title></head><body style="font-family:sans-serif;background:#0f172a;color:#e2e8f0;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;"><div style="background:#1e293b;padding:32px;border-radius:12px;max-width:460px;text-align:center;"><h2>Instalador bloqueado</h2><p>Já existe uma configuração ou trava de instalação. Remova <code>install.php</code> do servidor por segurança.</p></div></body></html>');
}

$error = '';
$success = '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$defaultThemeUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => $scheme === 'https',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();
if (empty($_SESSION['install_csrf'])) {
    $_SESSION['install_csrf'] = bin2hex(random_bytes(32));
}
$installCsrfToken = $_SESSION['install_csrf'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($installCsrfToken, (string) ($_POST['csrf_token'] ?? ''))) {
        http_response_code(403);
        exit('Sessão expirada. Atualize a página e tente novamente.');
    }
    $host = trim($_POST['db_host'] ?? 'localhost');
    $port = (int) ($_POST['db_port'] ?? 3306);
    $name = trim($_POST['db_name'] ?? 'dooplay_keys');
    $user = trim($_POST['db_user'] ?? '');
    $pass = (string) ($_POST['db_pass'] ?? '');
    $initialKey = trim($_POST['initial_key'] ?? '');
    $themeVersion = trim($_POST['theme_version'] ?? '2.5.5');
    $themeUrl = trim($_POST['theme_url'] ?? 'https://seusite.com/dooplay');
    $adminPassword = (string) ($_POST['admin_password'] ?? '');
    $adminPasswordConfirm = (string) ($_POST['admin_password_confirm'] ?? '');

    if ($host === '' || $name === '' || $user === '' || !preg_match('/^[A-Za-z0-9_]+$/', $name) || str_contains($host, ';')) {
        $error = 'Preencha os dados do banco com valores válidos.';
    } elseif ($port < 1 || $port > 65535) {
        $error = 'Informe uma porta válida para o banco.';
    } elseif (strlen($adminPassword) < 12) {
        $error = 'A senha do painel deve ter pelo menos 12 caracteres.';
    } elseif (!hash_equals($adminPassword, $adminPasswordConfirm)) {
        $error = 'As senhas do painel não conferem.';
    } elseif (filter_var($themeUrl, FILTER_VALIDATE_URL) === false || !in_array(strtolower((string) parse_url($themeUrl, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        $error = 'Informe uma URL válida para o tema.';
    } else {
        try {
            $safeDb = $name;
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $safeDb);
            $pdo = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            ]);

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `licenses` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `license_key` VARCHAR(128) NOT NULL UNIQUE,
                    `status` ENUM('valid', 'inactive', 'disabled', 'expired') NOT NULL DEFAULT 'valid',
                    `license_limit` INT UNSIGNED NOT NULL DEFAULT 1 COMMENT '0 = ilimitado',
                    `expires_at` DATETIME NULL DEFAULT NULL COMMENT 'NULL = vitalicio',
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `license_sites` (
                    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
                    `license_id` INT UNSIGNED NOT NULL,
                    `site_url` VARCHAR(255) NOT NULL,
                    `activated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY `uniq_license_site` (`license_id`, `site_url`),
                    CONSTRAINT `fk_license_sites_license`
                        FOREIGN KEY (`license_id`) REFERENCES `licenses`(`id`) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
            ");

            if ($initialKey !== '') {
                $stmt = $pdo->prepare('INSERT IGNORE INTO `licenses` (`license_key`, `status`, `license_limit`, `expires_at`) VALUES (:key, "valid", 5, NULL)');
                $stmt->execute([':key' => $initialKey]);
            }

            $configContent = "<?php\ndeclare(strict_types=1);\n\nreturn " . var_export([
                'db' => [
                    'host'    => $host,
                    'port'    => $port,
                    'name'    => $safeDb,
                    'user'    => $user,
                    'pass'    => $pass,
                    'charset' => 'utf8mb4',
                ],
                'theme' => [
                    'new_version' => $themeVersion,
                    'url'         => $themeUrl,
                    'package'     => '',
                ],
                'admin_pass_hash' => password_hash($adminPassword, PASSWORD_DEFAULT),
                'api_token' => bin2hex(random_bytes(32)),
                'trusted_proxies' => [],
            ], true) . ";\n";

            $lockHandle = @fopen($lockFile, 'x');
            if ($lockHandle === false) {
                throw new RuntimeException('Could not create installation lock.');
            }
            $lockContents = date('c');
            $lockWritten = fwrite($lockHandle, $lockContents);
            fclose($lockHandle);
            if ($lockWritten !== strlen($lockContents)) {
                @unlink($lockFile);
                throw new RuntimeException('Could not write installation lock.');
            }
            $written = file_put_contents($configFile, $configContent, LOCK_EX);
            if ($written !== strlen($configContent)) {
                @unlink($configFile);
                @unlink($lockFile);
                throw new RuntimeException('Could not write configuration file.');
            }
            if (DIRECTORY_SEPARATOR !== '\\') {
                @chmod($configFile, 0600);
                @chmod($lockFile, 0600);
            }
            $success = 'Instalação concluída com sucesso! Agora apague o arquivo install.php do servidor.';
        } catch (Throwable $e) {
            error_log('Dooplay Key Server installer failed: ' . $e->getMessage());
            $error = 'Não foi possível concluir a instalação. Confira os dados do banco e o log privado do servidor.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Dooplay Key Server — Web Installer</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 24px; display: flex; justify-content: center; align-items: center; min-height: 100vh; }
        .card { background: #1e293b; border: 1px solid #334155; border-radius: 12px; padding: 28px; width: 100%; max-width: 480px; box-shadow: 0 20px 40px rgba(0,0,0,.35); }
        h1 { margin: 0 0 8px; font-size: 20px; color: #f8fafc; }
        p.sub { margin: 0 0 20px; font-size: 14px; color: #94a3b8; }
        label { display: block; font-size: 13px; margin-bottom: 6px; color: #cbd5e1; }
        input { width: 100%; padding: 10px 12px; margin-bottom: 14px; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #f8fafc; font-size: 14px; }
        .row { display: grid; grid-template-columns: 2fr 1fr; gap: 12px; }
        button { width: 100%; padding: 12px; border: 0; border-radius: 8px; background: #3b82f6; color: #fff; font-weight: 600; font-size: 15px; cursor: pointer; }
        button:hover { background: #2563eb; }
        .alert { padding: 12px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }
        .error { background: #7f1d1d; color: #fecaca; border: 1px solid #ef4444; }
        .success { background: #14532d; color: #bbf7d0; border: 1px solid #22c55e; }
    </style>
</head>
<body>
    <div class="card">
        <h1>Dooplay Key Server</h1>
        <p class="sub">Instalador Web 100% Online</p>

        <?php if ($error): ?>
            <div class="alert error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div>
        <?php else: ?>
            <form method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($installCsrfToken, ENT_QUOTES, 'UTF-8') ?>">
                <div class="row">
                    <div>
                        <label>Host MySQL</label>
                        <input type="text" name="db_host" value="<?= htmlspecialchars($_POST['db_host'] ?? 'localhost', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                    <div>
                        <label>Porta</label>
                        <input type="number" name="db_port" value="<?= htmlspecialchars($_POST['db_port'] ?? '3306', ENT_QUOTES, 'UTF-8') ?>" required>
                    </div>
                </div>
                <label>Nome do Banco</label>
                <input type="text" name="db_name" value="<?= htmlspecialchars($_POST['db_name'] ?? 'dooplay_keys', ENT_QUOTES, 'UTF-8') ?>" required>

                <label>Usuário MySQL</label>
                <input type="text" name="db_user" value="<?= htmlspecialchars($_POST['db_user'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>

                <label>Senha MySQL</label>
                <input type="password" name="db_pass" value="">

                <label>Key Inicial de Teste</label>
                <input type="text" name="initial_key" value="<?= htmlspecialchars($_POST['initial_key'] ?? '', ENT_QUOTES, 'UTF-8') ?>">

                <label>Senha do painel (mínimo 12 caracteres)</label>
                <input type="password" name="admin_password" minlength="12" autocomplete="new-password" required>

                <label>Confirme a senha do painel</label>
                <input type="password" name="admin_password_confirm" minlength="12" autocomplete="new-password" required>

                <div class="row">
                    <div>
                        <label>URL do Tema</label>
                        <input type="url" name="theme_url" value="<?= htmlspecialchars($_POST['theme_url'] ?? $defaultThemeUrl, ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                    <div>
                        <label>Versão</label>
                        <input type="text" name="theme_version" value="<?= htmlspecialchars($_POST['theme_version'] ?? '2.5.5', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                </div>

                <button type="submit">Instalar Servidor de Keys</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
