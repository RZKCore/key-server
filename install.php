<?php
declare(strict_types=1);

$lockFile = __DIR__ . '/install.lock';
$configFile = __DIR__ . '/config.php';

if (file_exists($lockFile)) {
    http_response_code(403);
    die('<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Instalador Bloqueado</title></head><body style="font-family:sans-serif;background:#0f172a;color:#e2e8f0;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;"><div style="background:#1e293b;padding:32px;border-radius:12px;max-width:460px;text-align:center;"><h2>Instalador já concluído</h2><p>O arquivo <code>install.lock</code> existe. Remova <code>install.php</code> do servidor por segurança.</p></div></body></html>');
}

$error = '';
$success = '';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$defaultThemeUrl = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = trim($_POST['db_host'] ?? 'localhost');
    $port = (int) ($_POST['db_port'] ?? 3306);
    $name = trim($_POST['db_name'] ?? 'dooplay_keys');
    $user = trim($_POST['db_user'] ?? '');
    $pass = (string) ($_POST['db_pass'] ?? '');
    $initialKey = trim($_POST['initial_key'] ?? 'DOOPLAY-TEST-0001-0001');
    $themeVersion = trim($_POST['theme_version'] ?? '2.5.5');
    $themeUrl = trim($_POST['theme_url'] ?? 'https://seusite.com/dooplay');

    if ($host === '' || $name === '' || $user === '') {
        $error = 'Preencha host, nome do banco e usuário.';
    } else {
        try {
            $safeDb = str_replace('`', '', $name);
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
            ], true) . ";\n";

            if (file_put_contents($configFile, $configContent) === false) {
                throw new RuntimeException('Não foi possível gravar config.php. Verifique as permissões da pasta.');
            }

            file_put_contents($lockFile, date('c'));
            $success = 'Instalação concluída com sucesso! Agora apague o arquivo install.php do servidor.';
        } catch (Throwable $e) {
            $error = 'Erro na instalação: ' . $e->getMessage();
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
                <input type="text" name="initial_key" value="<?= htmlspecialchars($_POST['initial_key'] ?? 'DOOPLAY-TEST-0001-0001', ENT_QUOTES, 'UTF-8') ?>">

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
