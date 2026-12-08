<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use Throwable;

class Installer extends Controller
{
    public function index(): string
    {
        if (is_file(ROOTPATH . 'install.lock') || is_file(ROOTPATH . '.env')) {
            return view('installer/locked');
        }

        return view('installer/form', ['csrf' => csrf_field(), 'detectedUrl' => $this->detectedBaseUrl()]);
    }

    public function install(): string
    {
        helper('form');

        if (is_file(ROOTPATH . 'install.lock') || is_file(ROOTPATH . '.env')) {
            return view('installer/locked');
        }

        $host = trim((string) $this->request->getPost('db_host'));
        $port = (int) $this->request->getPost('db_port');
        $database = trim((string) $this->request->getPost('db_name'));
        $username = trim((string) $this->request->getPost('db_user'));
        $password = (string) $this->request->getPost('db_pass');
        $adminPassword = (string) $this->request->getPost('admin_password');
        $adminUsername = trim((string) $this->request->getPost('admin_username'));
        $detectedUrl = $this->detectedBaseUrl();

        if ($host === '' || strlen($host) > 255 || preg_match('/[\x00-\x20\x7F]/', $host)
            || !preg_match('/^[A-Za-z0-9_]+$/D', $database) || strlen($database) > 64
            || $username === '' || strlen($username) > 64 || preg_match('/[\x00-\x1F\x7F]/', $username)
            || preg_match('/[\x00-\x1F\x7F]/', $password) || str_contains($password, '${') || $port < 1 || $port > 65535) {
            return view('installer/form', ['csrf' => csrf_field(), 'detectedUrl' => $detectedUrl, 'error' => 'Confira os dados de conexão do MySQL.']);
        }
        if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $adminUsername) || strlen($adminPassword) < 12 || !hash_equals($adminPassword, (string) $this->request->getPost('admin_password_confirm'))) {
            return view('installer/form', ['csrf' => csrf_field(), 'detectedUrl' => $detectedUrl, 'error' => 'Use uma senha de painel com 12 caracteres ou mais e confirme-a corretamente.']);
        }

        try {
            $baseUrl = rtrim($detectedUrl, '/');
            $pdo = new \PDO("mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4", $username, $password, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
                \PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            $pdo->exec("CREATE TABLE IF NOT EXISTS licenses (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, license_key VARCHAR(128) NOT NULL UNIQUE, product_slug VARCHAR(48) NOT NULL DEFAULT 'dooplay', status ENUM('valid','inactive','disabled','expired') NOT NULL DEFAULT 'valid', license_limit INT UNSIGNED NOT NULL DEFAULT 1, expires_at DATETIME NULL, customer_name VARCHAR(128) NOT NULL DEFAULT '', customer_email VARCHAR(160) NOT NULL DEFAULT '', payment_id VARCHAR(64) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_licenses_product(product_slug)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS license_sites (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, license_id INT UNSIGNED NOT NULL, site_url VARCHAR(255) NOT NULL, activated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY uniq_license_site (license_id, site_url), CONSTRAINT fk_license_sites_license FOREIGN KEY (license_id) REFERENCES licenses(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS license_logs (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, license_key VARCHAR(128) NOT NULL, action VARCHAR(32) NOT NULL, site_url VARCHAR(255) NOT NULL DEFAULT '', ip_address VARCHAR(45) NOT NULL DEFAULT '', status VARCHAR(32) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX idx_logs_created(created_at), INDEX idx_logs_key(license_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS blocked_targets (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, target VARCHAR(255) NOT NULL UNIQUE, reason VARCHAR(255) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS admin_users (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, username VARCHAR(40) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, active TINYINT(1) NOT NULL DEFAULT 1, locale VARCHAR(10) NOT NULL DEFAULT 'pt-BR', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (setting_key VARCHAR(64) PRIMARY KEY, setting_value TEXT NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $pdo->exec("CREATE TABLE IF NOT EXISTS keyserver_updates (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, version VARCHAR(64) NOT NULL, files_updated INT UNSIGNED NOT NULL DEFAULT 0, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_keyserver_updates_applied(applied_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $admin = $pdo->prepare('INSERT INTO admin_users (username, password_hash) SELECT ?, ? WHERE NOT EXISTS (SELECT 1 FROM admin_users)');
            $admin->execute([$adminUsername, password_hash($adminPassword, PASSWORD_DEFAULT)]);
            $tokenQuery = $pdo->query("SELECT setting_value FROM app_settings WHERE setting_key = 'api_token'");
            $apiToken = $tokenQuery->fetchColumn();
            if ($apiToken === false) {
                $apiToken = bin2hex(random_bytes(32));
            }
            $setting = $pdo->prepare('INSERT IGNORE INTO app_settings (setting_key, setting_value) VALUES (?, ?)');
            foreach ([
                'api_token' => $apiToken,
                'theme_version' => '2.5.5',
                'theme_url' => '',
                'package_url' => '',
                'package_file' => '',
                'changelog' => '',
            ] as $settingKey => $settingValue) {
                $setting->execute([$settingKey, $settingValue]);
            }
            $pdo->exec("CREATE TABLE IF NOT EXISTS theme_products (id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY, product_slug VARCHAR(48) NOT NULL UNIQUE, name VARCHAR(128) NOT NULL, version VARCHAR(32) NOT NULL DEFAULT '1.0.0', info_url VARCHAR(2048) NOT NULL DEFAULT '', changelog TEXT NOT NULL, package_url VARCHAR(2048) NOT NULL DEFAULT '', package_file VARCHAR(255) NOT NULL DEFAULT '', github_owner VARCHAR(39) NOT NULL DEFAULT '', github_repo VARCHAR(100) NOT NULL DEFAULT '', github_prefix VARCHAR(80) NOT NULL DEFAULT '', active TINYINT(1) NOT NULL DEFAULT 1, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            $product = $pdo->prepare("INSERT IGNORE INTO theme_products (product_slug,name,version,info_url,changelog,package_url,package_file,github_owner,github_repo,github_prefix) VALUES ('dooplay','Dooplay','2.5.5','','','','','RZKCore','dooplay_by_rzkcore','dooplay-')");
            $product->execute();

            $env = "CI_ENVIRONMENT = production\napp.baseURL = '" . $baseUrl . "/'\ndatabase.default.hostname = '" . $this->quoteEnvValue($host) . "'\ndatabase.default.port = {$port}\ndatabase.default.database = '" . $this->quoteEnvValue($database) . "'\ndatabase.default.username = '" . $this->quoteEnvValue($username) . "'\ndatabase.default.password = '" . $this->quoteEnvValue($password) . "'\ndatabase.default.DBDriver = MySQLi\ndatabase.default.DBDebug = false\ndatabase.default.charset = utf8mb4\ndatabase.default.DBCollat = utf8mb4_unicode_ci\nkeyserver.adminPasswordHash = '" . password_hash($adminPassword, PASSWORD_DEFAULT) . "'\nkeyserver.apiToken = '" . $apiToken . "'\n";
            if (file_put_contents(ROOTPATH . '.env', $env, LOCK_EX) === false) {
                throw new \RuntimeException('Não foi possível salvar a configuração. Dê permissão de gravação à pasta da aplicação durante a instalação.');
            }
            if (file_put_contents(ROOTPATH . 'install.lock', bin2hex(random_bytes(32)), LOCK_EX) === false) {
                throw new \RuntimeException('Não foi possível bloquear o instalador. Revise a permissão de escrita da pasta.');
            }

            return view('installer/done', ['apiToken' => $apiToken]);
        } catch (Throwable $exception) {
            log_message('error', 'Falha na instalação do Key Server: {message}', ['message' => $exception->getMessage()]);
            return view('installer/form', ['csrf' => csrf_field(), 'detectedUrl' => $detectedUrl, 'error' => 'A instalação falhou. Confira os dados e as permissões e consulte o registro privado do servidor.']);
        }
    }

    private function quoteEnvValue(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "\\'"], $value);
    }

    private function detectedBaseUrl(): string
    {
        $hostHeader = trim((string) $this->request->getServer('HTTP_HOST'));
        $parts = parse_url('http://' . $hostHeader);
        if (!is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            throw new \RuntimeException('Não foi possível detectar o endereço do site. Confira o domínio usado no navegador.');
        }

        $host = strtolower((string) $parts['host']);
        $validHost = filter_var($host, FILTER_VALIDATE_IP) !== false
            || preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/D', $host) === 1;
        $port = $parts['port'] ?? null;
        if (!$validHost || ($port !== null && ($port < 1 || $port > 65535))) {
            throw new \RuntimeException('O endereço detectado pelo navegador é inválido.');
        }

        $scheme = $this->request->isSecure() ? 'https' : 'http';
        $authority = $host . ($port !== null ? ':' . $port : '');
        $requestPath = parse_url((string) $this->request->getServer('REQUEST_URI'), PHP_URL_PATH);
        $basePath = is_string($requestPath) ? preg_replace('~(?:/index\.php)?/install/?$~i', '', $requestPath) : '';
        $basePath = '/' . trim((string) $basePath, '/');
        if ($basePath === '/') {
            return $scheme . '://' . $authority . '/';
        }

        return $scheme . '://' . $authority . $basePath . '/';
    }
}
