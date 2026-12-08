<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class LicenseApi extends Controller
{
    public function index(): ResponseInterface
    {
        if (strtolower($this->request->getMethod()) === 'options') {
            $this->setApiCorsHeaders();
            return $this->response->setHeader('Cache-Control', 'no-store')->setStatusCode(204);
        }

        $input = $this->request->getGet();
        foreach ($this->request->getPost() as $key => $value) {
            $input[$key] = $value;
        }
        $action = $this->stringValue($input['edd_action'] ?? '');
        if (!$action) {
            if (strtolower($this->request->getMethod()) === 'get') {
                $products = [];
                try {
                    $db = db_connect();
                    if ($db->tableExists('theme_products')) {
                        $products = $db->table('theme_products')
                            ->select('name, product_slug, version, info_url')
                            ->where('active', 1)
                            ->orderBy('name', 'ASC')
                            ->get()
                            ->getResultArray();
                    }
                } catch (Throwable $exception) {
                    log_message('error', 'Falha ao carregar o catálogo público da RZKStore: {type}', ['type' => get_class($exception)]);
                }

                return $this->response->setBody(view('store/home', ['products' => $products]));
            }

            return $this->response->setStatusCode(405)->setJSON(['error' => 'method_not_allowed']);
        }

        $this->setApiCorsHeaders();
        $this->response->setHeader('Cache-Control', 'no-store, private');
        $key = $this->stringValue($input['license'] ?? '') ?? '';
        $productSlug = $this->stringValue($input['product'] ?? 'dooplay') ?? 'dooplay';
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,47}$/D', $productSlug)) {
            return $this->json(['license' => 'invalid', 'error' => 'invalid_product'], 400);
        }
        $site = $this->normalizeSiteUrl($this->stringValue($input['url'] ?? null));
        if ($site === '') {
            return $this->json(['license' => 'invalid', 'error' => 'invalid_site_url'], 400);
        }
        if (strlen($key) > 128) {
            return $this->json(['license' => 'invalid', 'error' => 'invalid_license_key'], 400);
        }
        if (! in_array($action, ['activate_license', 'check_license', 'deactivate_license', 'get_version', 'download_package', 'get_companion_version', 'download_companion_package'], true)) {
            return $this->json(['license' => 'invalid', 'error' => 'unknown_action'], 400);
        }

        $db = db_connect();
        try {
            $requestIp = $this->request->getIPAddress();
            $bracketedIp = filter_var($requestIp, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $requestIp . ']' : $requestIp;
            $blocked = $db->table('blocked_targets')->groupStart()->where('target', $site)->orWhere('target', $requestIp)->orWhere('target', $bracketedIp)->groupEnd()->countAllResults();
            if ($blocked > 0) {
                $this->logAction($key ?: 'blocked', $action ?: 'blocked', $site, 'blocked');
                return $this->json(['license' => 'invalid', 'error' => 'blocked'], 403);
            }

            if (in_array($action, ['get_companion_version', 'download_companion_package'], true)) {
                if ($productSlug !== 'dooplay' || $key === '' || $this->activeLicenseForSite($key, $site, 'dooplay') === null) {
                    $this->logAction($key ?: 'anonymous', $action, $site, 'denied');
                    return $this->json(['error' => 'invalid_license'], 403);
                }

                $releaseManager = new \App\Libraries\ThemeGitHubReleaseManager();
                if (! $releaseManager->configured()) {
                    return $this->json(['error' => 'companion_unavailable'], 503);
                }

                try {
                    $release = $releaseManager->latestCompanion();
                    if ($action === 'get_companion_version') {
                        $this->logAction($key, $action, $site, 'valid');
                        return $this->json([
                            'name' => 'RZK Dooplay Companion',
                            'slug' => 'rzk-dooplay-companion',
                            'version' => $release['version'],
                            'prerelease' => $release['prerelease'],
                            'requires' => '6.0',
                            'requires_php' => '7.4',
                            'tested' => $release['version'],
                            'sha256' => preg_match('/^sha256:([a-f0-9]{64})$/i', (string) $release['digest'], $digest) ? strtolower($digest[1]) : '',
                            'sections' => ['description' => 'Companion oficial para licença e atualizações do Dooplay.'],
                        ]);
                    }

                    $path = $releaseManager->downloadCompanion($release);
                    $filename = 'rzk-dooplay-companion-' . $release['version'] . '.zip';
                    $this->logAction($key, $action, $site, 'valid');
                    register_shutdown_function(static function () use ($path): void {
                        if (is_file($path) && ! is_link($path)) {
                            @unlink($path);
                        }
                    });
                    return $this->response->download($path, null)->setFileName($filename);
                } catch (Throwable $exception) {
                    log_message('error', 'Falha ao consultar/baixar RZK Dooplay Companion pelo GitHub: {type}', ['type' => get_class($exception)]);
                    $this->logAction($key, $action, $site, 'unavailable');
                    return $this->json(['error' => 'companion_unavailable'], 503);
                }
            }

            if ($action === 'get_version') {
                $settings = $this->productSettings($productSlug);
                if ($settings === null) {
                    $this->logAction($key ?: 'anonymous', $action, $site, 'unknown_product');
                    return $this->json(['error' => 'product_not_found'], 404);
                }
                $package = '';
                $packageFile = basename((string) ($settings['package_file'] ?? ''));
                $externalPackage = (string) ($settings['package_url'] ?? '');
                if (($packageFile !== '' || $externalPackage !== '') && $key !== '') {
                    $license = $db->table('licenses')->where(['license_key' => $key, 'product_slug' => $productSlug])->get()->getRowArray();
                    if ($license && $this->status($license) === 'valid') {
                        $package = site_url('/?edd_action=download_package&license=' . rawurlencode($key) . '&product=' . rawurlencode($productSlug));
                    }
                }
                $sha = $packageFile !== '' && is_file(ROOTPATH . 'releases/' . $packageFile) ? hash_file('sha256', ROOTPATH . 'releases/' . $packageFile) : '';
                $changelog = (string) ($settings['changelog'] ?? '');
                $this->logAction($key ?: 'anonymous', $action, $site, 'ok');
                return $this->json(['new_version' => $settings['version'] ?? '1.0.0', 'url' => $settings['info_url'] ?? '', 'package' => $package, 'sha256' => $sha, 'changelog' => $changelog, 'sections' => ['changelog' => nl2br(esc($changelog))]]);
            }

            if ($action === 'download_package') {
                $settings = $this->productSettings($productSlug);
                if ($settings === null) {
                    return $this->json(['error' => 'product_not_found'], 404);
                }
                $license = $this->findLicense($key);
                $file = basename((string) ($settings['package_file'] ?? ''));
                $path = ROOTPATH . 'releases/' . $file;
                if ($key === '' || !$license || ($license['product_slug'] ?? 'dooplay') !== $productSlug || $this->status($license) !== 'valid') {
                    $this->logAction($key, $action, $site, 'denied');
                    return $this->json(['error' => 'invalid_license'], 403);
                }
                if ($file !== '' && is_file($path)) {
                    $this->logAction($key, $action, $site, 'valid');
                    return $this->response->download($path, null)->setFileName($file);
                }
                $externalPackage = (string) ($settings['package_url'] ?? '');
                $scheme = strtolower((string) parse_url($externalPackage, PHP_URL_SCHEME));
                if ($externalPackage !== '' && filter_var($externalPackage, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true)) {
                    $this->logAction($key, $action, $site, 'valid_external');
                    return redirect()->to($externalPackage);
                }
                if ($file === '' || !is_file($path)) {
                    return $this->json(['error' => 'package_not_found'], 404);
                }
            }

            if ($action === '' || $key === '') {
                return $this->json(['license' => 'invalid', 'error' => 'missing_parameters'], 400);
            }
            $license = $db->table('licenses')->where(['license_key' => $key, 'product_slug' => $productSlug])->get()->getRowArray();
            if (!$license) {
                $this->logAction($key, $action, $site, 'invalid');
                return $this->json(['license' => 'invalid', 'site_count' => 0, 'license_limit' => 0]);
            }

            $id = (int) $license['id'];
            $limit = (int) $license['license_limit'];
            $expires = $license['expires_at'] ?: 'lifetime';
            if ($action === 'activate_license') {
                $db->transBegin();
                $licenseTable = $db->protectIdentifiers('licenses', true);
                $lockSuffix = $db->DBDriver === 'MySQLi' ? ' FOR UPDATE' : '';
                $locked = $db->query('SELECT * FROM ' . $licenseTable . ' WHERE id = ?' . $lockSuffix, [$id])->getRowArray();
                if (!$locked || $this->status($locked) !== 'valid') {
                    $db->transCommit();
                    $this->logAction($key, $action, $site, $locked ? $this->status($locked) : 'invalid');
                    return $this->json(['license' => $locked ? $this->status($locked) : 'invalid', 'expires' => $expires, 'site_count' => $this->siteCount($id), 'license_limit' => $limit]);
                }
                $existing = $db->table('license_sites')->where(['license_id' => $id, 'site_url' => $site])->countAllResults();
                $count = $this->siteCount($id);
                if (!$existing && $limit > 0 && $count >= $limit) {
                    $db->transCommit();
                    $this->logAction($key, $action, $site, 'no_activations_left');
                    return $this->json(['license' => 'invalid', 'error' => 'no_activations_left', 'expires' => $expires, 'site_count' => $count, 'license_limit' => $limit]);
                }
                if (!$existing) {
                    $db->table('license_sites')->insert(['license_id' => $id, 'site_url' => $site]);
                    $count++;
                }
                $db->transCommit();
                $this->logAction($key, $action, $site, 'valid');
                return $this->json(['license' => 'valid', 'expires' => $expires, 'site_count' => $count, 'license_limit' => $limit]);
            }

            if ($action === 'deactivate_license') {
                $db->table('license_sites')->where(['license_id' => $id, 'site_url' => $site])->delete();
                $this->logAction($key, $action, $site, 'deactivated');
                return $this->json(['license' => 'deactivated', 'expires' => $expires, 'site_count' => $this->siteCount($id), 'license_limit' => $limit]);
            }
            if ($action === 'check_license') {
                $count = $this->siteCount($id);
                $this->logAction($key, $action, $site, $this->status($license));
                return $this->json(['license' => $this->status($license), 'expires' => $expires, 'site_count' => $count, 'license_limit' => $limit, 'activations_left' => $limit === 0 ? 'unlimited' : max(0, $limit - $count), 'customer_name' => $license['customer_name'] ?: 'RZK Store', 'customer_email' => $license['customer_email'] ?: 'suporte@rzkcine.online', 'payment_id' => $license['payment_id'] ?: '#' . $id]);
            }
            return $this->json(['license' => 'invalid', 'error' => 'unknown_action'], 400);
        } catch (Throwable $e) {
            log_message('error', 'License API failure: {message}', ['message' => $e->getMessage()]);
            if ($db->transStatus() === false) {
                $db->transRollback();
            }
            return $this->json(['license' => 'invalid', 'error' => 'database_unavailable'], 503);
        }
    }

    public function admin(): ResponseInterface
    {
        $auth = (string) ($this->request->getServer('HTTP_AUTHORIZATION') ?? '');
        $auth = $this->request->getHeaderLine('Authorization');
        $saved = (string) (db_connect()->table('app_settings')->where('setting_key', 'api_token')->get()->getRow('setting_value') ?? '');
        if (!preg_match('/^Bearer\s+(.+)$/i', $auth, $match) || $saved === '' || !hash_equals($saved, trim($match[1]))) {
            return $this->json(['ok' => false, 'error' => 'unauthorized'], 401);
        }
        $raw = $this->request->getBody();
        if (strlen($raw) > 16384) {
            return $this->json(['ok' => false, 'error' => 'request_too_large'], 413);
        }
        $input = str_contains(strtolower((string) $this->request->getHeaderLine('Content-Type')), 'application/json') ? json_decode($raw, true) : $this->request->getPost();
        if (!is_array($input)) {
            return $this->json(['ok' => false, 'error' => 'invalid_json'], 400);
        }
        $action = $input['action'] ?? '';
        if (!is_string($action)) {
            return $this->json(['ok' => false, 'error' => 'missing_action'], 400);
        }
        if (!in_array($action, ['create', 'renew', 'disable', 'enable'], true)) {
            return $this->json(['ok' => false, 'error' => 'unknown_action'], 400);
        }
        $db = db_connect();
        $rawKey = $input['license_key'] ?? '';
        if (!is_string($rawKey)) {
            return $this->json(['ok' => false, 'error' => 'invalid_license_key'], 400);
        }
        $key = trim($rawKey);
        if ($action === 'create') {
            $rawKey = $input['license_key'] ?? '';
            if (!is_string($rawKey)) {
                return $this->json(['ok' => false, 'error' => 'invalid_license_key'], 400);
            }
            $productSlug = is_string($input['product'] ?? null) ? trim($input['product']) : 'dooplay';
            $key = $key ?: strtoupper(substr($productSlug, 0, 3)) . '-' . strtoupper(bin2hex(random_bytes(16)));
            $limit = is_scalar($input['license_limit'] ?? 1) ? filter_var($input['license_limit'] ?? 1, FILTER_VALIDATE_INT) : false;
            $days = is_scalar($input['days'] ?? 0) ? filter_var($input['days'] ?? 0, FILTER_VALIDATE_INT) : false;
            if (strlen($key) > 128 || preg_match('/[\x00-\x1F\x7F]/', $key) || $limit === false || $limit < 0 || $days === false || $days < 0 || $days > 36500) {
                return $this->json(['ok' => false, 'error' => 'invalid_license_settings'], 400);
            }
            $expiry = $days > 0 ? date('Y-m-d 23:59:59', strtotime('+' . $days . ' days')) : null;
            if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,47}$/D', $productSlug) || ! $db->table('theme_products')->where(['product_slug' => $productSlug, 'active' => 1])->countAllResults()) {
                return $this->json(['ok' => false, 'error' => 'invalid_product'], 400);
            }
            try {
                $db->table('licenses')->insert(['license_key' => $key, 'product_slug' => $productSlug, 'status' => 'valid', 'license_limit' => $limit, 'expires_at' => $expiry]);
            } catch (Throwable) {
                return $this->json(['ok' => false, 'error' => 'license_key_exists'], 409);
            }
            return $this->json(['ok' => true, 'license_key' => $key, 'product' => $productSlug, 'license_limit' => $limit, 'expires_at' => $expiry]);
        }
        if ($key === '' || strlen($key) > 128 || preg_match('/[\x00-\x1F\x7F]/', $key)) {
            return $this->json(['ok' => false, 'error' => 'invalid_license_key'], 400);
        }
        $license = $db->table('licenses')->where('license_key', $key)->get()->getRowArray();
        if (!$license) {
            return $this->json(['ok' => false, 'error' => 'license_not_found'], 404);
        }
        if ($action === 'renew') {
            $rawDays = $input['days'] ?? 30;
            $days = is_scalar($rawDays) ? filter_var($rawDays, FILTER_VALIDATE_INT) : false;
            if ($days === false || $days < 1 || $days > 36500) {
                return $this->json(['ok' => false, 'error' => 'invalid_days'], 400);
            }
            $expiry = date('Y-m-d 23:59:59', strtotime('+' . $days . ' days'));
            $db->table('licenses')->where('id', $license['id'])->update(['status' => 'valid', 'expires_at' => $expiry]);
            return $this->json(['ok' => true, 'license_key' => $key, 'expires_at' => $expiry]);
        }
        $status = $action === 'enable' ? 'valid' : 'disabled';
        $db->table('licenses')->where('id', $license['id'])->update(['status' => $status]);
        return $this->json(['ok' => true, 'license_key' => $key, 'status' => $status]);
    }

    private function json(array $data, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($data);
    }

    private function setApiCorsHeaders(): void
    {
        $this->response->setHeader('Access-Control-Allow-Origin', '*')
            ->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->setHeader('Access-Control-Allow-Headers', 'Content-Type, Authorization');
    }

    private function stringValue(mixed $value): ?string
    {
        return is_string($value) || is_int($value) ? trim((string) $value) : null;
    }

    private function normalizeSiteUrl(?string $url): string
    {
        if ($url === null) return 'default';
        if ($url === '' || strlen($url) > 2048) return '';
        $parsed = parse_url(preg_match('~^[A-Za-z][A-Za-z0-9+.-]*://~', $url) ? $url : '//' . $url);
        if (!is_array($parsed) || empty($parsed['host']) || isset($parsed['user']) || isset($parsed['pass'])) return '';
        if (isset($parsed['scheme']) && !in_array(strtolower($parsed['scheme']), ['http', 'https'], true)) return '';
        $host = strtolower(rtrim(trim((string) $parsed['host'], '[]'), '.'));
        if (filter_var($host, FILTER_VALIDATE_IP) === false && !preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/D', $host)) return '';
        if (isset($parsed['port']) && ((int) $parsed['port'] < 1 || (int) $parsed['port'] > 65535)) return '';
        $normalized = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $host . ']' : $host;
        if (isset($parsed['port'])) $normalized .= ':' . (int) $parsed['port'];
        return strlen($normalized) <= 255 ? $normalized : '';
    }

    private function findLicense(string $key): ?array
    {
        return db_connect()->table('licenses')->where('license_key', $key)->get()->getRowArray();
    }

    private function activeLicenseForSite(string $key, string $site, string $productSlug = 'dooplay'): ?array
    {
        $license = db_connect()->table('licenses')->where(['license_key' => $key, 'product_slug' => $productSlug])->get()->getRowArray();
        if (! $license || $this->status($license) !== 'valid') {
            return null;
        }

        $active = db_connect()->table('license_sites')
            ->where(['license_id' => (int) $license['id'], 'site_url' => $site])
            ->countAllResults();

        return $active > 0 ? $license : null;
    }

    private function status(array $license): string
    {
        if ($license['status'] !== 'valid') return $license['status'];
        return !empty($license['expires_at']) && strtotime($license['expires_at']) < time() ? 'expired' : 'valid';
    }

    private function siteCount(int $id): int
    {
        return (int) db_connect()->table('license_sites')->where('license_id', $id)->countAllResults();
    }

    private function logAction(string $key, string $action, string $site, string $status): void
    {
        try {
            db_connect()->table('license_logs')->insert(['license_key' => substr($key, 0, 128), 'action' => substr($action, 0, 32), 'site_url' => substr($site, 0, 255), 'ip_address' => substr($this->request->getIPAddress(), 0, 45), 'status' => substr($status, 0, 32)]);
        } catch (Throwable) {
            // Logging failures must not break license validation.
        }
    }

    private function settings(): array
    {
        $rows = db_connect()->table('app_settings')->get()->getResultArray();
        $settings = [];
        foreach ($rows as $row) $settings[$row['setting_key']] = $row['setting_value'];
        return $settings;
    }

    /** Product-specific publication, with app_settings fallback for legacy Dooplay installs. */
    private function productSettings(string $slug): ?array
    {
        $db = db_connect();
        if ($db->tableExists('theme_products')) {
            $product = $db->table('theme_products')->where(['product_slug' => $slug, 'active' => 1])->get()->getRowArray();
            if ($product) {
                return $product;
            }
        }
        if ($slug !== 'dooplay') {
            return null;
        }
        $legacy = $this->settings();
        return [
            'version' => $legacy['theme_version'] ?? '1.0.0', 'info_url' => $legacy['theme_url'] ?? '',
            'package_url' => $legacy['package_url'] ?? '', 'package_file' => $legacy['package_file'] ?? '',
            'changelog' => $legacy['changelog'] ?? '',
        ];
    }
}
