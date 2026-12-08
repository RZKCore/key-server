<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\Database\BaseBuilder;
use App\Libraries\GitHubReleaseManager;
use App\Libraries\UpdateManager;

class Admin extends Controller
{
    public function loginForm(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (session()->get('admin_id')) {
            return redirect()->to(site_url('admin'));
        }

        helper('form');
        return view('admin/login', ['csrf' => csrf_field(), 'error' => null]);
    }

    public function login(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        helper('form');
        // CI4 cache keys reject reserved characters such as ':'.
        $loginBucket = 'admin-login-' . hash('sha256', $this->request->getIPAddress());
        if (! service('throttler')->check($loginBucket, 8, 60)) {
            return view('admin/login', ['csrf' => csrf_field(), 'error' => lang('Admin.login.tooManyAttempts')]);
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $user = db_connect()->table('admin_users')->where('username', $username)->get()->getRowArray();

        if (!$user || (int) ($user['active'] ?? 1) !== 1 || !password_verify($password, $user['password_hash'])) {
            return view('admin/login', ['csrf' => csrf_field(), 'error' => lang('Admin.login.invalidCredentials')]);
        }

        session()->regenerate(true);
        session()->set([
            'admin_id' => (int) $user['id'],
            'admin_username' => $user['username'],
            'admin_locale' => in_array($user['locale'] ?? 'pt-BR', ['pt-BR', 'en'], true) ? ($user['locale'] ?? 'pt-BR') : 'pt-BR',
        ]);
        return redirect()->to(site_url('admin'));
    }

    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $today = date('Y-m-d H:i:s');
        $expiryWindow = date('Y-m-d H:i:s', strtotime('+30 days'));
        $updates = $db->tableExists('keyserver_updates')
            ? $db->table('keyserver_updates')->orderBy('id', 'DESC')->limit(10)->get()->getResultArray()
            : [];
        $recentActivity = $db->tableExists('license_logs')
            ? $db->table('license_logs')->select('license_key, action, site_url, status, created_at')->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->limit(8)->get()->getResultArray()
            : [];
        return view('admin/dashboard', [
            'username' => session()->get('admin_username'),
            'licenses' => $db->table('licenses')->countAllResults(),
            'active' => $db->table('licenses')->where('status', 'valid')->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $today)->groupEnd()->countAllResults(),
            'expiring' => $db->table('licenses')->where('status', 'valid')->where('expires_at >', $today)->where('expires_at <=', $expiryWindow)->countAllResults(),
            'sites' => $db->table('license_sites')->countAllResults(),
            'recentLicenses' => $db->table('licenses')->orderBy('id', 'DESC')->limit(8)->get()->getResultArray(),
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
            'updates' => $updates,
            'recentActivity' => $recentActivity,
        ]);
    }

    public function licenses(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $rawQuery = $this->request->getGet('q');
        $query = is_string($rawQuery) ? mb_substr(trim($rawQuery), 0, 128) : '';
        $rawStatus = $this->request->getGet('status');
        $status = is_string($rawStatus) ? $rawStatus : '';
        if (! in_array($status, ['', 'valid', 'expired', 'disabled', 'inactive'], true)) {
            $status = '';
        }
        $validity = (string) $this->request->getGet('validity');
        if (! in_array($validity, ['', 'lifetime', 'dated', 'expiring'], true)) {
            $validity = '';
        }
        $limitFilter = (string) $this->request->getGet('limit_filter');
        if (! in_array($limitFilter, ['', 'limited', 'unlimited'], true)) {
            $limitFilter = '';
        }
        $sort = (string) $this->request->getGet('sort');
        $sorts = ['newest' => ['id', 'DESC'], 'oldest' => ['id', 'ASC'], 'expiry_asc' => ['expires_at', 'ASC'], 'expiry_desc' => ['expires_at', 'DESC'], 'customer' => ['customer_name', 'ASC'], 'limit' => ['license_limit', 'ASC']];
        if (! isset($sorts[$sort])) {
            $sort = 'newest';
        }
        $perPage = 20;
        $now = date('Y-m-d H:i:s');

        $count = $this->filterLicenseQuery($db->table('licenses'), $query, $status, $validity, $limitFilter, $now)->countAllResults();
        $totalPages = max(1, (int) ceil($count / $perPage));
        $rawPage = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT);
        $page = min(max(1, $rawPage === false ? 1 : $rawPage), $totalPages);
        $licenses = $this->filterLicenseQuery($db->table('licenses'), $query, $status, $validity, $limitFilter, $now)
            ->orderBy($sorts[$sort][0], $sorts[$sort][1])
            ->orderBy('id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        foreach ($licenses as &$license) {
            if ($license['status'] === 'valid' && ! empty($license['expires_at']) && strtotime($license['expires_at']) < time()) {
                $license['status'] = 'expired';
            }
        }
        unset($license);

        $pageLinks = [];
        for ($number = max(1, $page - 2); $number <= min($totalPages, $page + 2); $number++) {
            $params = array_filter(['q' => $query, 'status' => $status, 'validity' => $validity, 'limit_filter' => $limitFilter, 'sort' => $sort, 'page' => $number], static fn ($value): bool => $value !== '' && $value !== null);
            $pageLinks[] = ['number' => $number, 'url' => site_url('admin/licenses') . '?' . http_build_query($params)];
        }
        $previousParams = array_filter(['q' => $query, 'status' => $status, 'validity' => $validity, 'limit_filter' => $limitFilter, 'sort' => $sort, 'page' => max(1, $page - 1)], static fn ($value): bool => $value !== '' && $value !== null);
        $nextParams = array_filter(['q' => $query, 'status' => $status, 'validity' => $validity, 'limit_filter' => $limitFilter, 'sort' => $sort, 'page' => min($totalPages, $page + 1)], static fn ($value): bool => $value !== '' && $value !== null);
        $exportParams = array_filter(['q' => $query, 'status' => $status, 'validity' => $validity, 'limit_filter' => $limitFilter, 'sort' => $sort], static fn ($value): bool => $value !== '' && $value !== null);

        return view('admin/licenses', [
            'username' => session()->get('admin_username'),
            'licenses' => $licenses,
            'products' => $db->table('theme_products')->where('active', 1)->orderBy('name')->get()->getResultArray(),
            'count' => $count,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageLinks' => $pageLinks,
            'previousUrl' => site_url('admin/licenses') . '?' . http_build_query($previousParams),
            'nextUrl' => site_url('admin/licenses') . '?' . http_build_query($nextParams),
            'start' => $count === 0 ? 0 : (($page - 1) * $perPage) + 1,
            'end' => min($page * $perPage, $count),
            'query' => $query,
            'statusFilter' => $status,
            'validityFilter' => $validity,
            'limitFilter' => $limitFilter,
            'sortFilter' => $sort,
            'exportUrl' => site_url('admin/licenses/export') . ($exportParams ? '?' . http_build_query($exportParams) : ''),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
            'csrf' => csrf_field(),
        ]);
    }

    public function activations(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $rawQuery = $this->request->getGet('q');
        $query = is_string($rawQuery) ? mb_substr(trim($rawQuery), 0, 128) : '';
        $perPage = 25;
        $builder = $db->table('license_sites ls')
            ->select('ls.id AS activation_id, ls.license_id, ls.site_url, ls.activated_at, l.license_key, l.customer_name, l.customer_email, l.license_limit')
            ->join('licenses l', 'l.id = ls.license_id');
        if ($query !== '') {
            $builder->groupStart()
                ->like('ls.site_url', $query)
                ->orLike('l.license_key', $query)
                ->orLike('l.customer_name', $query)
                ->orLike('l.customer_email', $query)
                ->groupEnd();
        }

        $count = $builder->countAllResults(false);
        $totalPages = max(1, (int) ceil($count / $perPage));
        $rawPage = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT);
        $page = min(max(1, $rawPage === false ? 1 : $rawPage), $totalPages);
        $activations = $builder->orderBy('ls.activated_at', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        $counts = [];
        $licenseIds = array_values(array_unique(array_map(static fn (array $row): int => (int) $row['license_id'], $activations)));
        if ($licenseIds !== []) {
            $countRows = $db->table('license_sites')->select('license_id, COUNT(*) AS site_count')
                ->whereIn('license_id', $licenseIds)->groupBy('license_id')->get()->getResultArray();
            foreach ($countRows as $countRow) {
                $counts[(int) $countRow['license_id']] = (int) $countRow['site_count'];
            }
        }
        foreach ($activations as &$activation) {
            $activation['site_count'] = $counts[(int) $activation['license_id']] ?? 0;
        }
        unset($activation);

        $pageLinks = [];
        for ($number = max(1, $page - 2); $number <= min($totalPages, $page + 2); $number++) {
            $params = array_filter(['q' => $query, 'page' => $number], static fn ($value): bool => $value !== '' && $value !== null);
            $pageLinks[] = ['number' => $number, 'url' => site_url('admin/activations') . '?' . http_build_query($params)];
        }
        $previousParams = array_filter(['q' => $query, 'page' => max(1, $page - 1)], static fn ($value): bool => $value !== '' && $value !== null);
        $nextParams = array_filter(['q' => $query, 'page' => min($totalPages, $page + 1)], static fn ($value): bool => $value !== '' && $value !== null);

        return view('admin/activations', [
            'username' => session()->get('admin_username'),
            'activations' => $activations,
            'count' => $count,
            'query' => $query,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageLinks' => $pageLinks,
            'previousUrl' => site_url('admin/activations') . '?' . http_build_query($previousParams),
            'nextUrl' => site_url('admin/activations') . '?' . http_build_query($nextParams),
            'start' => $count === 0 ? 0 : (($page - 1) * $perPage) + 1,
            'end' => min($page * $perPage, $count),
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
        ]);
    }

    public function removeActivation(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $activation = $db->table('license_sites ls')
            ->select('ls.id, ls.license_id, ls.site_url, l.license_key')
            ->join('licenses l', 'l.id = ls.license_id')
            ->where('ls.id', $id)->get()->getRowArray();
        if (! $activation) {
            session()->setFlashdata('admin_error', lang('Admin.activations.notFound'));
            return redirect()->to(site_url('admin/activations'));
        }

        $db->table('license_sites')->where('id', $id)->delete();
        try {
            $db->table('license_logs')->insert([
                'license_key' => $activation['license_key'],
                'action' => 'admin_deactivate',
                'site_url' => $activation['site_url'],
                'ip_address' => substr($this->request->getIPAddress(), 0, 45),
                'status' => 'removed_by_admin',
            ]);
        } catch (\Throwable $exception) {
            log_message('warning', 'Ativação removida, mas não foi possível registrar a auditoria: {message}', ['message' => $exception->getMessage()]);
        }

        session()->setFlashdata('admin_message', lang('Admin.activations.removed'));
        $query = $this->request->getPost('q');
        $query = is_string($query) ? mb_substr(trim($query), 0, 128) : '';
        return redirect()->to(site_url('admin/activations') . ($query !== '' ? '?' . http_build_query(['q' => $query]) : ''));
    }

    public function logs(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $filters = $this->logFilters();
        $perPage = 50;
        $builder = $this->filterLogQuery($db->table('license_logs'), $filters);
        $count = $builder->countAllResults(false);
        $totalPages = max(1, (int) ceil($count / $perPage));
        $rawPage = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT);
        $page = min(max(1, $rawPage === false ? 1 : $rawPage), $totalPages);
        $logs = $builder->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')
            ->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        $actions = array_column($db->table('license_logs')->select('action')->distinct()->orderBy('action')->get()->getResultArray(), 'action');
        $statuses = array_column($db->table('license_logs')->select('status')->distinct()->orderBy('status')->get()->getResultArray(), 'status');
        $params = array_filter($filters, static fn ($value): bool => $value !== '');
        $pageLinks = [];
        for ($number = max(1, $page - 2); $number <= min($totalPages, $page + 2); $number++) {
            $pageLinks[] = ['number' => $number, 'url' => site_url('admin/logs') . '?' . http_build_query($params + ['page' => $number])];
        }
        $previousUrl = site_url('admin/logs') . '?' . http_build_query($params + ['page' => max(1, $page - 1)]);
        $nextUrl = site_url('admin/logs') . '?' . http_build_query($params + ['page' => min($totalPages, $page + 1)]);

        return view('admin/logs', [
            'username' => session()->get('admin_username'),
            'logs' => $logs,
            'count' => $count,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageLinks' => $pageLinks,
            'previousUrl' => $previousUrl,
            'nextUrl' => $nextUrl,
            'start' => $count === 0 ? 0 : (($page - 1) * $perPage) + 1,
            'end' => min($page * $perPage, $count),
            'filters' => $filters,
            'actions' => $actions,
            'statuses' => $statuses,
            'exportUrl' => site_url('admin/logs/export') . ($params ? '?' . http_build_query($params) : ''),
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
        ]);
    }

    public function exportLogs(): \CodeIgniter\HTTP\ResponseInterface|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $filters = $this->logFilters();
        $rows = $this->filterLogQuery(db_connect()->table('license_logs'), $filters)
            ->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, lang('Admin.logs.csvHeaders'));
        foreach ($rows as $row) {
            $values = [(string) $row['id'], $row['created_at'], $row['license_key'], $row['action'], $row['site_url'], $row['ip_address'], $row['status']];
            foreach ($values as &$value) {
                if (preg_match('/^[\\s]*[=+@-]/u', $value)) $value = "'" . $value;
            }
            unset($value);
            fputcsv($stream, $values);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $this->response->download('registros-' . date('Y-m-d') . '.csv', $csv, true)->setHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    private function logFilters(): array
    {
        $filters = [];
        foreach (['q' => 128, 'action' => 32, 'status' => 32] as $field => $limit) {
            $value = $this->request->getGet($field);
            $filters[$field] = is_string($value) ? mb_substr(trim($value), 0, $limit) : '';
        }
        foreach (['from', 'to'] as $field) {
            $value = $this->request->getGet($field);
            $filters[$field] = is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : '';
        }
        return $filters;
    }

    private function filterLogQuery(BaseBuilder $builder, array $filters): BaseBuilder
    {
        if ($filters['q'] !== '') {
            $builder->groupStart()->like('license_key', $filters['q'])->orLike('site_url', $filters['q'])->groupEnd();
        }
        if ($filters['action'] !== '') $builder->where('action', $filters['action']);
        if ($filters['status'] !== '') $builder->where('status', $filters['status']);
        if ($filters['from'] !== '') $builder->where('created_at >=', $filters['from'] . ' 00:00:00');
        if ($filters['to'] !== '') $builder->where('created_at <=', $filters['to'] . ' 23:59:59');
        return $builder;
    }

    public function blockedTargets(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $rawQuery = $this->request->getGet('q');
        $query = is_string($rawQuery) ? mb_substr(trim($rawQuery), 0, 255) : '';
        $builder = $db->table('blocked_targets');
        if ($query !== '') {
            $builder->groupStart()->like('target', $query)->orLike('reason', $query)->groupEnd();
        }
        $perPage = 25;
        $count = $builder->countAllResults(false);
        $totalPages = max(1, (int) ceil($count / $perPage));
        $rawPage = filter_var($this->request->getGet('page'), FILTER_VALIDATE_INT);
        $page = min(max(1, $rawPage === false ? 1 : $rawPage), $totalPages);
        $targets = $builder->orderBy('created_at', 'DESC')->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        $pageLinks = [];
        for ($number = max(1, $page - 2); $number <= min($totalPages, $page + 2); $number++) {
            $params = array_filter(['q' => $query, 'page' => $number], static fn ($value): bool => $value !== '' && $value !== null);
            $pageLinks[] = ['number' => $number, 'url' => site_url('admin/blocked-targets') . '?' . http_build_query($params)];
        }
        $previousParams = array_filter(['q' => $query, 'page' => max(1, $page - 1)], static fn ($value): bool => $value !== '' && $value !== null);
        $nextParams = array_filter(['q' => $query, 'page' => min($totalPages, $page + 1)], static fn ($value): bool => $value !== '' && $value !== null);

        return view('admin/blocked_targets', [
            'username' => session()->get('admin_username'),
            'targets' => $targets,
            'query' => $query,
            'count' => $count,
            'page' => $page,
            'totalPages' => $totalPages,
            'pageLinks' => $pageLinks,
            'previousUrl' => site_url('admin/blocked-targets') . '?' . http_build_query($previousParams),
            'nextUrl' => site_url('admin/blocked-targets') . '?' . http_build_query($nextParams),
            'start' => $count === 0 ? 0 : (($page - 1) * $perPage) + 1,
            'end' => min($page * $perPage, $count),
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
        ]);
    }

    public function createBlockedTarget(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $rawTarget = trim((string) $this->request->getPost('target'));
        $target = $this->normalizeBlockedTarget($rawTarget);
        $reason = trim((string) $this->request->getPost('reason'));
        if ($target === null || mb_strlen($reason) > 255) {
            session()->setFlashdata('admin_error', lang('Admin.blocked.invalidInput'));
            return redirect()->to(site_url('admin/blocked-targets'));
        }

        try {
            db_connect()->table('blocked_targets')->insert(['target' => $target, 'reason' => $reason]);
            session()->setFlashdata('admin_message', lang('Admin.blocked.addedMessage'));
        } catch (\Throwable $exception) {
            log_message('warning', 'Não foi possível adicionar o bloqueio {target}: {message}', ['target' => $target, 'message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', lang('Admin.blocked.existsMessage'));
        }
        return redirect()->to(site_url('admin/blocked-targets'));
    }

    public function removeBlockedTarget(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $target = $db->table('blocked_targets')->where('id', $id)->get()->getRowArray();
        if (! $target) {
            session()->setFlashdata('admin_error', lang('Admin.blocked.missingMessage'));
        } else {
            $db->table('blocked_targets')->where('id', $id)->delete();
        session()->setFlashdata('admin_message', lang('Admin.blocked.removedMessage'));
        }

        $query = $this->request->getPost('q');
        $query = is_string($query) ? mb_substr(trim($query), 0, 255) : '';
        return redirect()->to(site_url('admin/blocked-targets') . ($query !== '' ? '?' . http_build_query(['q' => $query]) : ''));
    }

    private function normalizeBlockedTarget(string $value): ?string
    {
        if ($value === '' || strlen($value) > 2048) return null;
        $value = trim($value);
        if (filter_var($value, FILTER_VALIDATE_IP) !== false) {
            return filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . strtolower($value) . ']' : $value;
        }

        $hasScheme = preg_match('~^[A-Za-z][A-Za-z0-9+.-]*://~', $value) === 1;
        if ($hasScheme && ! preg_match('~^https?://~i', $value)) return null;
        $parts = parse_url($hasScheme ? $value : '//' . $value);
        if (! is_array($parts) || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return null;
        $host = strtolower(rtrim(trim((string) $parts['host'], '[]'), '.'));
        $isIp = filter_var($host, FILTER_VALIDATE_IP) !== false;
        $isDomain = preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/D', $host) === 1;
        if (! $isIp && ! $isDomain) return null;
        if (isset($parts['port']) && ((int) $parts['port'] < 1 || (int) $parts['port'] > 65535)) return null;
        $normalized = filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) ? '[' . $host . ']' : $host;
        if (isset($parts['port'])) $normalized .= ':' . (int) $parts['port'];
        return strlen($normalized) <= 255 ? $normalized : null;
    }

    public function integrations(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $logs = $db->table('license_logs')->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->limit(15)->get()->getResultArray();
        return view('admin/integrations', [
            'username' => session()->get('admin_username'),
            'logs' => $logs,
            'endpoint' => site_url('api_admin.php'),
            'csrf' => csrf_field(),
            'csrfName' => csrf_token(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
        ]);
    }

    public function revealApiToken(): \CodeIgniter\HTTP\ResponseInterface|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $token = (string) (db_connect()->table('app_settings')->where('setting_key', 'api_token')->get()->getRow('setting_value') ?? '');
        return $this->response->setJSON(['ok' => true, 'token' => $token, 'csrf' => csrf_hash()]);
    }

    public function rotateApiToken(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $token = bin2hex(random_bytes(32));
        try {
            $db->transStart();
            $exists = $db->table('app_settings')->where('setting_key', 'api_token')->countAllResults();
            if ($exists) {
                $db->table('app_settings')->where('setting_key', 'api_token')->update(['setting_value' => $token]);
            } else {
                $db->table('app_settings')->insert(['setting_key' => 'api_token', 'setting_value' => $token]);
            }
            $db->transComplete();
            if ($db->transStatus() !== true) {
                throw new \RuntimeException('Token update failed.');
            }
        } catch (\Throwable $exception) {
            log_message('error', 'Admin API token rotation failed: {message}', ['message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', lang('Admin.integrations.rotateFailed'));
            return redirect()->to(site_url('admin/integrations'));
        }
        session()->setFlashdata('admin_message', lang('Admin.integrations.rotateSuccess'));
        return redirect()->to(site_url('admin/integrations'));
    }

    public function settings(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $appConfig = config(\Config\App::class);
        $cookieConfig = config(\Config\Cookie::class);
        $filtersConfig = config(\Config\Filters::class);
        $installerLocked = is_file(ROOTPATH . 'install.lock') && is_file(ROOTPATH . '.env');
        $readinessChecks = [
            ['label' => lang('Admin.settings.checkProduction'), 'ok' => ENVIRONMENT === 'production'],
            ['label' => lang('Admin.settings.checkHttps'), 'ok' => $this->request->isSecure() && $appConfig->forceGlobalSecureRequests],
            ['label' => lang('Admin.settings.checkCookie'), 'ok' => $cookieConfig->secure],
            ['label' => lang('Admin.settings.checkDatabaseDebug'), 'ok' => ! $db->DBDebug],
            ['label' => lang('Admin.settings.checkHeaders'), 'ok' => in_array('secureheaders', $filtersConfig->required['after'], true) || in_array('secureheaders', $filtersConfig->globals['after'], true)],
            ['label' => lang('Admin.settings.checkDebug'), 'ok' => defined('CI_DEBUG') && CI_DEBUG === false],
            ['label' => lang('Admin.settings.checkWritable'), 'ok' => is_dir(WRITEPATH) && is_writable(WRITEPATH)],
            ['label' => lang('Admin.settings.checkInstaller'), 'ok' => $installerLocked],
        ];

        return view('admin/settings', [
            'username' => session()->get('admin_username'),
            'admins' => $db->table('admin_users')->orderBy('username', 'ASC')->get()->getResultArray(),
            'environment' => [
                'php' => PHP_VERSION,
                'codeigniter' => \CodeIgniter\CodeIgniter::CI_VERSION,
                'database' => $db->DBDriver,
                'https' => $this->request->isSecure(),
                'writable' => is_writable(WRITEPATH),
                'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
            ],
            'readinessChecks' => $readinessChecks,
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
        ]);
    }

    public function createAdmin(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        if (! preg_match('/^[A-Za-z0-9_.-]{3,40}$/D', $username) || strlen($password) < 12) {
            session()->setFlashdata('admin_error', lang('Admin.messages.invalidAdminInput'));
            return redirect()->to(site_url('admin/settings'));
        }

        try {
            db_connect()->table('admin_users')->insert([
                'username' => $username,
                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                'active' => 1,
            ]);
            session()->setFlashdata('admin_message', lang('Admin.messages.adminCreated'));
        } catch (\Throwable) {
            session()->setFlashdata('admin_error', lang('Admin.messages.adminExists'));
        }

        return redirect()->to(site_url('admin/settings'));
    }

    public function updateAdmin(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $admin = $db->table('admin_users')->where('id', $id)->get()->getRowArray();
        if (! $admin) {
            session()->setFlashdata('admin_error', lang('Admin.messages.adminMissing'));
            return redirect()->to(site_url('admin/settings'));
        }

        $action = (string) $this->request->getPost('action');
        if ($action === 'password') {
            $password = (string) $this->request->getPost('password');
            if (strlen($password) < 12) {
                session()->setFlashdata('admin_error', lang('Admin.messages.passwordShort'));
            } else {
                $db->table('admin_users')->where('id', $id)->update(['password_hash' => password_hash($password, PASSWORD_DEFAULT)]);
                session()->setFlashdata('admin_message', lang('Admin.messages.passwordSaved'));
            }
        } elseif ($action === 'toggle') {
            $active = (int) ($admin['active'] ?? 1) === 1;
            $activeAdmins = $db->table('admin_users')->where('active', 1)->countAllResults();
            if ($active && ((int) $id === (int) session()->get('admin_id') || $activeAdmins <= 1)) {
                session()->setFlashdata('admin_error', lang('Admin.messages.selfOrLastAdmin'));
            } else {
                $db->table('admin_users')->where('id', $id)->update(['active' => $active ? 0 : 1]);
                session()->setFlashdata('admin_message', lang($active ? 'Admin.messages.adminDisabled' : 'Admin.messages.adminEnabled'));
            }
        } elseif ($action === 'locale') {
            $locale = (string) $this->request->getPost('locale');
            if ((int) $id !== (int) session()->get('admin_id') || ! in_array($locale, ['pt-BR', 'en'], true)) {
                session()->setFlashdata('admin_error', lang('Admin.messages.invalidLocale'));
            } else {
                $db->table('admin_users')->where('id', $id)->update(['locale' => $locale]);
                session()->set('admin_locale', $locale);
                service('language')->setLocale($locale);
                session()->setFlashdata('admin_message', lang('Admin.messages.localeSaved'));
            }
        } else {
            session()->setFlashdata('admin_error', lang('Admin.messages.invalidAction'));
        }

        return redirect()->to(site_url('admin/settings'));
    }

    public function theme(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $settings = [];
        foreach ($db->table('app_settings')->get()->getResultArray() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        $packageFile = basename((string) ($settings['package_file'] ?? ''));
        $packagePath = $packageFile !== '' ? ROOTPATH . 'releases' . DIRECTORY_SEPARATOR . $packageFile : '';
        $packageExists = $packagePath !== '' && is_file($packagePath);
        $githubManager = new \App\Libraries\ThemeGitHubReleaseManager();
        $githubThemeRelease = null;
        $githubThemeError = null;
        if ($githubManager->configured()) {
            try {
                $githubThemeRelease = $githubManager->latest();
            } catch (\Throwable $exception) {
                $githubThemeError = $exception->getMessage();
            }
        }

        return view('admin/theme', [
            'username' => session()->get('admin_username'),
            'settings' => $settings,
            'packageExists' => $packageExists,
            'packageSize' => $packageExists ? filesize($packagePath) : 0,
            'packageSha256' => $packageExists ? hash_file('sha256', $packagePath) : '',
            'githubThemeConfigured' => $githubManager->configured(),
            'githubThemeRelease' => $githubThemeRelease,
            'githubThemeError' => $githubThemeError,
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
        ]);
    }

    public function products(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) return redirect()->to(site_url('admin/login'));
        return view('admin/products', [
            'username' => session()->get('admin_username'),
            'products' => db_connect()->table('theme_products')->orderBy('name')->get()->getResultArray(),
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
        ]);
    }

    public function saveProduct(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) return redirect()->to(site_url('admin/login'));
        $slug = strtolower(trim((string) $this->request->getPost('product_slug')));
        $name = trim((string) $this->request->getPost('name'));
        $version = trim((string) $this->request->getPost('version'));
        $infoUrl = trim((string) $this->request->getPost('info_url'));
        $externalUrl = trim((string) $this->request->getPost('package_url'));
        $changelog = trim((string) $this->request->getPost('changelog'));
        $validUrl = static fn (string $url): bool => $url === '' || (filter_var($url, FILTER_VALIDATE_URL) !== false && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true));
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,47}$/D', $slug) || $name === '' || mb_strlen($name) > 128
            || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._+-]{0,31}$/D', $version) || ! $validUrl($infoUrl) || ! $validUrl($externalUrl) || mb_strlen($changelog) > 20000) {
            session()->setFlashdata('admin_error', 'Confira slug, nome, versão e URLs do produto.');
            return redirect()->to(site_url('admin/products'));
        }
        $db = db_connect();
        $existing = $db->table('theme_products')->where('product_slug', $slug)->get()->getRowArray();
        $packageFile = basename((string) ($existing['package_file'] ?? ''));
        $packageUrl = $externalUrl ?: (string) ($existing['package_url'] ?? '');
        $upload = $this->request->getFile('package');
        $movedPath = null;
        if ($upload && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $upload->isValid() || strtolower($upload->getClientExtension()) !== 'zip' || $upload->getSize() > 100 * 1024 * 1024) {
                session()->setFlashdata('admin_error', 'Envie um ZIP válido de até 100 MB.');
                return redirect()->to(site_url('admin/products'));
            }
            $zip = new \ZipArchive();
            if ($zip->open($upload->getTempName()) !== true || $zip->numFiles < 1) {
                session()->setFlashdata('admin_error', 'O arquivo enviado não é um ZIP válido.');
                return redirect()->to(site_url('admin/products'));
            }
            $zip->close();
            $hash = hash_file('sha256', $upload->getTempName());
            $packageFile = $slug . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $version) . '-' . substr((string) $hash, 0, 12) . '.zip';
            $releaseDir = ROOTPATH . 'releases';
            if (! is_dir($releaseDir) && ! @mkdir($releaseDir, 0750, true) && ! is_dir($releaseDir)) {
                session()->setFlashdata('admin_error', 'Não foi possível criar a pasta de pacotes.');
                return redirect()->to(site_url('admin/products'));
            }
            if (! $upload->move($releaseDir, $packageFile, true)) {
                session()->setFlashdata('admin_error', 'Não foi possível salvar o ZIP.');
                return redirect()->to(site_url('admin/products'));
            }
            $movedPath = $releaseDir . DIRECTORY_SEPARATOR . $packageFile;
            $packageUrl = '';
        }
        $row = ['product_slug' => $slug, 'name' => $name, 'version' => $version, 'info_url' => $infoUrl,
            'changelog' => $changelog, 'package_file' => $packageFile, 'package_url' => $packageUrl,
            'github_owner' => preg_match('/^[A-Za-z0-9-]{1,39}$/D', (string) $this->request->getPost('github_owner')) ? (string) $this->request->getPost('github_owner') : '',
            'github_repo' => preg_match('/^[A-Za-z0-9._-]{1,100}$/D', (string) $this->request->getPost('github_repo')) ? (string) $this->request->getPost('github_repo') : '',
            'github_prefix' => preg_match('/^[A-Za-z0-9._-]{1,80}$/D', (string) $this->request->getPost('github_prefix')) ? (string) $this->request->getPost('github_prefix') : '',
            'active' => $this->request->getPost('active') === '1' ? 1 : 0];
        try {
            if ($existing) $db->table('theme_products')->where('product_slug', $slug)->update($row);
            else $db->table('theme_products')->insert($row);
            if ($slug === 'dooplay') {
                foreach (['theme_version' => $version, 'theme_url' => $infoUrl, 'package_url' => $packageUrl, 'package_file' => $packageFile, 'changelog' => $changelog] as $settingKey => $settingValue) {
                    $found = $db->table('app_settings')->where('setting_key', $settingKey)->countAllResults();
                    if ($found) $db->table('app_settings')->where('setting_key', $settingKey)->update(['setting_value' => $settingValue]);
                    else $db->table('app_settings')->insert(['setting_key' => $settingKey, 'setting_value' => $settingValue]);
                }
            }
            session()->setFlashdata('admin_message', 'Produto salvo. As licenças e a publicação ficam vinculadas ao slug ' . $slug . '.');
        } catch (\Throwable $exception) {
            if ($movedPath && is_file($movedPath)) @unlink($movedPath);
            log_message('error', 'Falha ao salvar produto {slug}: {message}', ['slug' => $slug, 'message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', 'Não foi possível salvar o produto.');
        }
        return redirect()->to(site_url('admin/products'));
    }

    public function importProductFromGitHub(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) return redirect()->to(site_url('admin/login'));
        $slug = trim((string) $this->request->getPost('product_slug'));
        $db = db_connect();
        $product = $db->table('theme_products')->where('product_slug', $slug)->get()->getRowArray();
        $temporaryPath = null;
        try {
            if (! $product || ! $product['github_owner'] || ! $product['github_repo'] || ! $product['github_prefix']) {
                throw new \RuntimeException('Configure o repositório e o prefixo do ZIP deste produto primeiro.');
            }
            $manager = new \App\Libraries\ThemeGitHubReleaseManager();
            $release = $manager->latestFor($product['github_owner'], $product['github_repo'], $product['github_prefix']);
            $temporaryPath = $manager->download($release);
            $this->validateProductReleaseZip($temporaryPath, $slug);
            $hash = hash_file('sha256', $temporaryPath);
            if (! is_string($hash) || $hash === '') throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
            $packageFile = $slug . '-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $release['version']) . '-' . substr($hash, 0, 12) . '.zip';
            $directory = ROOTPATH . 'releases';
            if (! is_dir($directory) && ! @mkdir($directory, 0750, true) && ! is_dir($directory)) throw new \RuntimeException(lang('Admin.theme.mkdirFailed'));
            $destination = $directory . DIRECTORY_SEPARATOR . $packageFile;
            if (! @rename($temporaryPath, $destination)) throw new \RuntimeException(lang('Admin.theme.savePackageFailed'));
            $temporaryPath = null;
            @chmod($destination, 0640);
            try {
                $db->table('theme_products')->where('product_slug', $slug)->update([
                    'version' => $release['version'],
                    'info_url' => 'https://github.com/' . rawurlencode($product['github_owner']) . '/' . rawurlencode($product['github_repo']) . '/releases/tag/' . rawurlencode($release['tag']),
                    'changelog' => $release['notes'], 'package_url' => '', 'package_file' => $packageFile,
                ]);
                if ($slug === 'dooplay') {
                    foreach (['theme_version' => $release['version'], 'theme_url' => 'https://github.com/' . rawurlencode($product['github_owner']) . '/' . rawurlencode($product['github_repo']) . '/releases/tag/' . rawurlencode($release['tag']), 'package_url' => '', 'package_file' => $packageFile, 'changelog' => $release['notes']] as $settingKey => $settingValue) {
                        $db->table('app_settings')->where('setting_key', $settingKey)->update(['setting_value' => $settingValue]);
                    }
                }
            } catch (\Throwable $exception) {
                @unlink($destination);
                throw $exception;
            }
            session()->setFlashdata('admin_message', 'Importada versão ' . $release['version'] . ' para ' . $product['name'] . '.');
        } catch (\Throwable $exception) {
            if (is_string($temporaryPath) && is_file($temporaryPath)) @unlink($temporaryPath);
            log_message('error', 'Falha ao importar GitHub para produto {slug}: {message}', ['slug' => $slug, 'message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', $exception->getMessage());
        }
        return redirect()->to(site_url('admin/products'));
    }

    private function validateProductReleaseZip(string $path, string $slug): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true || $zip->numFiles < 2 || $zip->numFiles > 20000) throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
        $prefix = $slug . '/';
        $found = false;
        $expanded = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (! is_string($name) || str_contains($name, "\0")) { $zip->close(); throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid')); }
            $name = str_replace('\\', '/', $name);
            if (str_starts_with($name, '/') || str_contains($name, ':') || preg_match('~(?:^|/)\.\.(?:/|$)~', $name) || ! str_starts_with($name, $prefix)) {
                $zip->close();
                throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
            }
            $opsys = 0; $attributes = 0;
            if ($zip->getExternalAttributesIndex($i, $opsys, $attributes) && $opsys === \ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000) {
                $zip->close();
                throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
            }
            $stat = $zip->statIndex($i);
            $expanded += (int) ($stat['size'] ?? 0);
            if ($expanded > 400 * 1024 * 1024) { $zip->close(); throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid')); }
            $found = true;
        }
        $zip->close();
        if (! $found) throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
    }

    public function saveTheme(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $themeVersion = trim((string) $this->request->getPost('theme_version'));
        $themeUrl = trim((string) $this->request->getPost('theme_url'));
        $packageUrl = trim((string) $this->request->getPost('package_url'));
        $changelog = trim((string) $this->request->getPost('changelog'));
        $mode = (string) $this->request->getPost('package_mode');
        $validUrl = static fn (string $url): bool => $url === '' || (filter_var($url, FILTER_VALIDATE_URL) !== false && in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https'], true));

        if (! preg_match('/^[A-Za-z0-9][A-Za-z0-9._+-]{0,31}$/D', $themeVersion) || ! $validUrl($themeUrl) || ! $validUrl($packageUrl) || mb_strlen($changelog) > 20000 || ! in_array($mode, ['internal', 'external', 'none'], true)) {
            session()->setFlashdata('admin_error', lang('Admin.theme.invalid'));
            return redirect()->to(site_url('admin/theme'));
        }

        $db = db_connect();
        $currentFile = basename((string) ($db->table('app_settings')->where('setting_key', 'package_file')->get()->getRow('setting_value') ?? ''));
        $packageFile = $mode === 'internal' ? $currentFile : '';
        $storedPackageUrl = $mode === 'external' ? $packageUrl : '';
        $upload = $this->request->getFile('package');
        $movedPath = null;

        if ($upload !== null && $upload->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $upload->isValid() || strtolower($upload->getClientExtension()) !== 'zip' || $upload->getSize() > 100 * 1024 * 1024) {
                session()->setFlashdata('admin_error', lang('Admin.theme.selectZip'));
                return redirect()->to(site_url('admin/theme'));
            }
            if ($mode !== 'internal') {
                session()->setFlashdata('admin_error', lang('Admin.theme.chooseInternal'));
                return redirect()->to(site_url('admin/theme'));
            }

            $zip = new \ZipArchive();
            if ($zip->open($upload->getTempName()) !== true) {
                session()->setFlashdata('admin_error', lang('Admin.theme.invalidZip'));
                return redirect()->to(site_url('admin/theme'));
            }
            $zip->close();

            $sha256 = hash_file('sha256', $upload->getTempName());
            $safeVersion = preg_replace('/[^A-Za-z0-9._-]/', '-', $themeVersion);
            $packageFile = 'dooplay-' . $safeVersion . '-' . substr($sha256, 0, 12) . '.zip';
            $releaseDir = ROOTPATH . 'releases';
            if (! is_dir($releaseDir) && ! @mkdir($releaseDir, 0750, true) && ! is_dir($releaseDir)) {
                session()->setFlashdata('admin_error', lang('Admin.theme.mkdirFailed'));
                return redirect()->to(site_url('admin/theme'));
            }
            if (! $upload->move($releaseDir, $packageFile, true)) {
                session()->setFlashdata('admin_error', lang('Admin.theme.savePackageFailed'));
                return redirect()->to(site_url('admin/theme'));
            }
            $movedPath = $releaseDir . DIRECTORY_SEPARATOR . $packageFile;
            $storedPackageUrl = '';
        } elseif ($mode === 'internal' && ($currentFile === '' || ! is_file(ROOTPATH . 'releases' . DIRECTORY_SEPARATOR . $currentFile))) {
            session()->setFlashdata('admin_error', lang('Admin.theme.needPackage'));
            return redirect()->to(site_url('admin/theme'));
        } elseif ($mode === 'external' && $packageUrl === '') {
            session()->setFlashdata('admin_error', lang('Admin.theme.needExternal'));
            return redirect()->to(site_url('admin/theme'));
        }

        $settings = [
            'theme_version' => $themeVersion,
            'theme_url' => $themeUrl,
            'package_url' => $storedPackageUrl,
            'package_file' => $packageFile,
            'changelog' => $changelog,
        ];
        try {
            $db->transBegin();
            foreach ($settings as $key => $value) {
                $exists = $db->table('app_settings')->where('setting_key', $key)->countAllResults();
                if ($exists) {
                    $db->table('app_settings')->where('setting_key', $key)->update(['setting_value' => $value]);
                } else {
                    $db->table('app_settings')->insert(['setting_key' => $key, 'setting_value' => $value]);
                }
            }
            $db->table('theme_products')->where('product_slug', 'dooplay')->update([
                'version' => $themeVersion, 'info_url' => $themeUrl, 'package_url' => $storedPackageUrl,
                'package_file' => $packageFile, 'changelog' => $changelog,
            ]);
            if ($db->transStatus() === false) {
                throw new \RuntimeException('O banco recusou as configurações da versão.');
            }
            $db->transCommit();
        } catch (\Throwable $exception) {
            $db->transRollback();
            if ($movedPath !== null && is_file($movedPath)) @unlink($movedPath);
            log_message('error', 'Falha ao salvar a configuração do pacote Dooplay: {message}', ['message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', lang('Admin.theme.saveFailed'));
            return redirect()->to(site_url('admin/theme'));
        }

        session()->setFlashdata('admin_message', lang('Admin.theme.saved'));
        return redirect()->to(site_url('admin/theme'));
    }

    public function importThemeFromGitHub(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $temporaryPath = null;
        try {
            $manager = new \App\Libraries\ThemeGitHubReleaseManager();
            $release = $manager->latest();
            $temporaryPath = $manager->download($release);
            $this->validateThemeReleaseZip($temporaryPath, $release['version']);

            $releaseDir = ROOTPATH . 'releases';
            if (! is_dir($releaseDir) && ! @mkdir($releaseDir, 0750, true) && ! is_dir($releaseDir)) {
                throw new \RuntimeException(lang('Admin.theme.mkdirFailed'));
            }
            $sha256 = hash_file('sha256', $temporaryPath);
            if (! is_string($sha256) || $sha256 === '') {
                throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
            }
            $packageFile = 'dooplay-' . preg_replace('/[^A-Za-z0-9._-]/', '-', $release['version']) . '-' . substr($sha256, 0, 12) . '.zip';
            $finalPath = $releaseDir . DIRECTORY_SEPARATOR . $packageFile;
            if (! @rename($temporaryPath, $finalPath)) {
                throw new \RuntimeException(lang('Admin.theme.savePackageFailed'));
            }
            $temporaryPath = null;
            @chmod($finalPath, 0640);

            $db = db_connect();
            $settings = [
                'theme_version' => $release['version'],
                'theme_url' => 'https://github.com/RZKCore/dooplay_by_rzkcore/releases/tag/' . rawurlencode($release['tag']),
                'package_url' => '',
                'package_file' => $packageFile,
                'changelog' => $release['notes'],
            ];
            try {
                $db->transBegin();
                foreach ($settings as $key => $value) {
                    $exists = $db->table('app_settings')->where('setting_key', $key)->countAllResults();
                    if ($exists) {
                        $db->table('app_settings')->where('setting_key', $key)->update(['setting_value' => $value]);
                    } else {
                        $db->table('app_settings')->insert(['setting_key' => $key, 'setting_value' => $value]);
                    }
                }
                $db->table('theme_products')->where('product_slug', 'dooplay')->update([
                    'version' => $release['version'], 'info_url' => $settings['theme_url'],
                    'package_url' => '', 'package_file' => $packageFile, 'changelog' => $release['notes'],
                ]);
                if ($db->transStatus() === false) {
                    throw new \RuntimeException(lang('Admin.theme.saveFailed'));
                }
                $db->transCommit();
            } catch (\Throwable $exception) {
                $db->transRollback();
                @unlink($finalPath);
                throw $exception;
            }

            session()->setFlashdata('admin_message', lang('Admin.theme.githubImported', [$release['version']]));
        } catch (\Throwable $exception) {
            if (is_string($temporaryPath) && is_file($temporaryPath)) {
                @unlink($temporaryPath);
            }
            log_message('error', 'Falha ao importar Release privada do tema: {message}', ['message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', $exception->getMessage());
        }

        return redirect()->to(site_url('admin/theme'));
    }

    private function validateThemeReleaseZip(string $path, string $version): void
    {
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true || $zip->numFiles < 2 || $zip->numFiles > 20000) {
            throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
        }
        $hasStyle = false;
        $hasFunctions = false;
        for ($index = 0; $index < $zip->numFiles; $index++) {
            $name = $zip->getNameIndex($index);
            if (! is_string($name) || str_contains($name, "\0")) {
                $zip->close();
                throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
            }
            $normalized = str_replace('\\', '/', $name);
            if (str_starts_with($normalized, '/') || str_contains($normalized, ':') || preg_match('~(?:^|/)\.\.(?:/|$)~', $normalized) || ! str_starts_with($normalized, 'dooplay/')) {
                $zip->close();
                throw new \RuntimeException(lang('Admin.theme.githubPackageInvalid'));
            }
            $hasStyle = $hasStyle || $normalized === 'dooplay/style.css';
            $hasFunctions = $hasFunctions || $normalized === 'dooplay/functions.php';
        }
        $style = $zip->getFromName('dooplay/style.css');
        $functions = $zip->getFromName('dooplay/functions.php');
        $zip->close();
        if (! $hasStyle || ! $hasFunctions || ! is_string($style) || ! is_string($functions)
            || ! preg_match('/^Version:\s*' . preg_quote($version, '/') . '\s*$/mi', $style)
            || ! preg_match("/define\\(\\s*['\"]DOO_VERSION['\"]\\s*,\\s*['\"]" . preg_quote($version, '/') . "['\"]\\s*\\)/", $functions)) {
            throw new \RuntimeException(lang('Admin.theme.githubVersionMismatch'));
        }
    }

    public function licenseDetail(int $id): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $license = $db->table('licenses')->where('id', $id)->get()->getRowArray();
        if (! $license) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(lang('Admin.licenseDetail.notFound'));
        }

        if ($license['status'] === 'valid' && ! empty($license['expires_at']) && strtotime($license['expires_at']) < time()) {
            $license['status'] = 'expired';
        }

        $sites = $db->table('license_sites')->where('license_id', $id)->orderBy('activated_at', 'DESC')->get()->getResultArray();
        $logs = $db->table('license_logs')->where('license_key', $license['license_key'])->orderBy('id', 'DESC')->limit(25)->get()->getResultArray();
        $limit = (int) $license['license_limit'];

        return view('admin/license_detail', [
            'username' => session()->get('admin_username'),
            'license' => $license,
            'sites' => $sites,
            'logs' => $logs,
            'siteCount' => count($sites),
            'remaining' => $limit === 0 ? null : max(0, $limit - count($sites)),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion'),
            'csrf' => csrf_field(),
        ]);
    }

    public function updateLicense(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        if (! $db->table('licenses')->where('id', $id)->countAllResults()) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(lang('Admin.licenseDetail.notFound'));
        }

        $name = trim((string) $this->request->getPost('customer_name'));
        $email = trim((string) $this->request->getPost('customer_email'));
        $payment = trim((string) $this->request->getPost('payment_id'));
        $limit = filter_var($this->request->getPost('license_limit'), FILTER_VALIDATE_INT);
        if (mb_strlen($name) > 128 || mb_strlen($email) > 160 || mb_strlen($payment) > 64 || ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) || $limit === false || $limit < 0 || $limit > 2147483647) {
            session()->setFlashdata('admin_error', lang('Admin.licenseDetail.invalidCustomerData'));
            return redirect()->to(site_url('admin/licenses/' . $id));
        }

        $db->table('licenses')->where('id', $id)->update([
            'customer_name' => $name,
            'customer_email' => $email,
            'payment_id' => $payment,
            'license_limit' => $limit,
        ]);
        session()->setFlashdata('admin_message', lang('Admin.licenseDetail.licenseUpdated'));

        return redirect()->to(site_url('admin/licenses/' . $id));
    }

    public function renewLicense(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $days = filter_var($this->request->getPost('days'), FILTER_VALIDATE_INT);
        if ($days === false || $days < 1 || $days > 36500) {
            session()->setFlashdata('admin_error', lang('Admin.licenseDetail.invalidRenewal'));
            return redirect()->to(site_url('admin/licenses/' . $id));
        }

        $db = db_connect();
        $license = $db->table('licenses')->where('id', $id)->get()->getRowArray();
        if (! $license) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound(lang('Admin.licenseDetail.notFound'));
        }

        $now = time();
        $base = ! empty($license['expires_at']) && strtotime($license['expires_at']) > $now
            ? strtotime($license['expires_at'])
            : $now;
        $expiry = date('Y-m-d 23:59:59', strtotime('+' . $days . ' days', $base));
        $db->table('licenses')->where('id', $id)->update(['status' => 'valid', 'expires_at' => $expiry]);
        $expiryFormat = service('language')->getLocale() === 'en' ? 'M j, Y' : 'd/m/Y';
        session()->setFlashdata('admin_message', lang('Admin.licenseDetail.renewedUntil', [date($expiryFormat, strtotime($expiry))]));

        return redirect()->to(site_url('admin/licenses/' . $id));
    }

    public function exportLicenses(): \CodeIgniter\HTTP\ResponseInterface|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $query = $this->request->getGet('q');
        $query = is_string($query) ? mb_substr(trim($query), 0, 128) : '';
        $status = (string) $this->request->getGet('status');
        if (! in_array($status, ['', 'valid', 'expired', 'disabled', 'inactive'], true)) $status = '';
        $validity = (string) $this->request->getGet('validity');
        if (! in_array($validity, ['', 'lifetime', 'dated', 'expiring'], true)) $validity = '';
        $limitFilter = (string) $this->request->getGet('limit_filter');
        if (! in_array($limitFilter, ['', 'limited', 'unlimited'], true)) $limitFilter = '';
        $sort = (string) $this->request->getGet('sort');
        $sorts = ['newest' => ['id', 'DESC'], 'oldest' => ['id', 'ASC'], 'expiry_asc' => ['expires_at', 'ASC'], 'expiry_desc' => ['expires_at', 'DESC'], 'customer' => ['customer_name', 'ASC'], 'limit' => ['license_limit', 'ASC']];
        if (! isset($sorts[$sort])) $sort = 'newest';

        $now = date('Y-m-d H:i:s');
        $rows = $this->filterLicenseQuery(db_connect()->table('licenses'), $query, $status, $validity, $limitFilter, $now)
            ->orderBy($sorts[$sort][0], $sorts[$sort][1])->orderBy('id', 'DESC')->get()->getResultArray();
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");
        fputcsv($stream, lang('Admin.licenses.csvHeaders'));
        foreach ($rows as $row) {
            $values = [(string) $row['id'], $row['license_key'], $row['product_slug'] ?? 'dooplay', $row['customer_name'], $row['customer_email'], $row['status'], (string) $row['license_limit'], $row['expires_at'] ?? lang('Admin.licenses.lifetimeCsv'), $row['payment_id'], $row['created_at']];
            foreach ($values as &$value) {
                if (preg_match('/^[\\s]*[=+@-]/u', $value)) $value = "'" . $value;
            }
            unset($value);
            fputcsv($stream, $values);
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);
        return $this->response->download('licencas-' . date('Y-m-d') . '.csv', $csv, true)->setHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    private function filterLicenseQuery(BaseBuilder $builder, string $query, string $status, string $validity, string $limitFilter, string $now): BaseBuilder
    {
        if ($query !== '') {
            $builder->groupStart()
                ->like('license_key', $query)
                ->orLike('customer_name', $query)
                ->orLike('customer_email', $query)
                ->orLike('product_slug', $query)
                ->orLike('payment_id', $query)
                ->groupEnd();
        }

        if ($status === 'valid') {
            $builder->where('status', 'valid')->groupStart()->where('expires_at', null)->orWhere('expires_at >=', $now)->groupEnd();
        } elseif ($status === 'expired') {
            $builder->groupStart()
                ->where('status', 'expired')
                ->orGroupStart()->where('status', 'valid')->where('expires_at <', $now)->where('expires_at IS NOT NULL', null, false)->groupEnd()
                ->groupEnd();
        } elseif ($status !== '') {
            $builder->where('status', $status);
        }

        if ($validity === 'lifetime') {
            $builder->where('expires_at', null);
        } elseif ($validity === 'dated') {
            $builder->where('expires_at IS NOT NULL', null, false);
        } elseif ($validity === 'expiring') {
            $builder->where('expires_at >=', $now)->where('expires_at <=', date('Y-m-d H:i:s', strtotime('+30 days')));
        }

        if ($limitFilter === 'unlimited') {
            $builder->where('license_limit', 0);
        } elseif ($limitFilter === 'limited') {
            $builder->where('license_limit >', 0);
        }

        return $builder;
    }

    public function applyUpdate(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) return redirect()->to(site_url('admin/login'));

        $upload = $this->request->getFile('package');
        if ($upload === null) {
            session()->setFlashdata('admin_error', lang('Admin.updates.selectZipError'));
            return redirect()->to(site_url('admin/updates'));
        }

        try {
            $result = (new UpdateManager())->apply($upload);
            $message = $result['migrations'] !== []
                ? lang('Admin.updates.manualSuccessMigrations', [$result['version'], $result['files'], $result['backup'], implode(', ', $result['migrations'])])
                : lang('Admin.updates.manualSuccess', [$result['version'], $result['files'], $result['backup']]);
            session()->setFlashdata('admin_message', $message);
        } catch (\Throwable $exception) {
            log_message('error', 'Falha na atualização do Key Server: {message}', ['message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', $exception->getMessage());
        }

        return redirect()->to(site_url('admin/updates'));
    }

    public function updates(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $current = trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: lang('Admin.common.unknownVersion');
        $latest = null;
        $githubError = null;
        try {
            $latest = (new GitHubReleaseManager())->latest($this->request->getGet('refresh') === '1');
        } catch (\Throwable $exception) {
            $githubError = $exception->getMessage();
        }

        $db = db_connect();
        $history = $db->tableExists('keyserver_updates')
            ? $db->table('keyserver_updates')->orderBy('id', 'DESC')->limit(20)->get()->getResultArray()
            : [];

        return view('admin/updates', [
            'username' => session()->get('admin_username'),
            'version' => $current,
            'latestRelease' => $latest,
            'updateAvailable' => $latest !== null && version_compare(ltrim($latest['version'], 'vV'), ltrim($current, 'vV'), '>'),
            'githubError' => $githubError,
            'updates' => $history,
            'csrf' => csrf_field(),
        ]);
    }

    public function updateFromGitHub(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) {
            return redirect()->to(site_url('admin/login'));
        }

        $tag = $this->request->getPost('release_tag');
        if (! is_string($tag) || ! preg_match('/^v?\d+\.\d+\.\d+(?:-[A-Za-z0-9.-]+)?$/', $tag)) {
            session()->setFlashdata('admin_error', lang('Admin.updates.githubInvalid'));
            return redirect()->to(site_url('admin/updates'));
        }

        $archive = null;
        try {
            $github = new GitHubReleaseManager();
            $release = $github->latest(true);
            if (! hash_equals($release['tag'], $tag)) {
                throw new \RuntimeException(lang('Admin.updates.errors.releaseChanged'));
            }

            $current = trim((string) @file_get_contents(ROOTPATH . 'VERSION'));
            if (! version_compare(ltrim($release['version'], 'vV'), ltrim($current, 'vV'), '>')) {
                throw new \RuntimeException(lang('Admin.updates.updateError'));
            }

            $archive = $github->download($release, $tag);
            $result = (new UpdateManager())->applyArchive($archive, (int) filesize($archive), $tag);
            session()->setFlashdata('admin_message', lang('Admin.updates.githubSuccess', [$result['version'], $result['backup']]));
        } catch (\Throwable $exception) {
            log_message('error', 'Falha ao atualizar o Key Server pelo GitHub: {message}', ['message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', $exception->getMessage());
        } finally {
            if (is_string($archive) && is_file($archive)) {
                @unlink($archive);
            }
        }

        return redirect()->to(site_url('admin/updates'));
    }

    public function createLicense(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) return redirect()->to(site_url('admin/login'));

        $key = trim((string) $this->request->getPost('license_key'));
        $productSlug = trim((string) $this->request->getPost('product_slug')) ?: 'dooplay';
        $limit = filter_var($this->request->getPost('license_limit'), FILTER_VALIDATE_INT);
        $days = filter_var($this->request->getPost('days'), FILTER_VALIDATE_INT);
        if ($key === '') $key = strtoupper(substr($productSlug, 0, 3)) . '-' . strtoupper(bin2hex(random_bytes(16)));
        if (! preg_match('/^[a-z0-9][a-z0-9_-]{0,47}$/D', $productSlug) || ! db_connect()->table('theme_products')->where(['product_slug' => $productSlug, 'active' => 1])->countAllResults() || strlen($key) > 128 || preg_match('/[\x00-\x1F\x7F]/', $key) || $limit === false || $limit < 0 || $days === false || $days < 0 || $days > 36500) {
            session()->setFlashdata('admin_error', lang('Admin.licenseDetail.invalidCreateInput'));
            return redirect()->to(site_url('admin/licenses'));
        }
        $expiry = $days > 0 ? date('Y-m-d 23:59:59', strtotime('+' . $days . ' days')) : null;
        try {
            db_connect()->table('licenses')->insert([
                'license_key' => $key,
                'product_slug' => $productSlug,
                'status' => 'valid',
                'license_limit' => $limit,
                'expires_at' => $expiry,
                'customer_name' => mb_substr(trim((string) $this->request->getPost('customer_name')), 0, 128),
                'customer_email' => mb_substr(trim((string) $this->request->getPost('customer_email')), 0, 160),
                'payment_id' => mb_substr(trim((string) $this->request->getPost('payment_id')), 0, 64),
            ]);
            session()->setFlashdata('admin_message', lang('Admin.licenseDetail.licenseCreated', [$key]));
        } catch (\Throwable) {
            session()->setFlashdata('admin_error', lang('Admin.licenseDetail.duplicateLicense'));
        }
        return redirect()->to(site_url('admin/licenses'));
    }

    public function setLicenseStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (! $this->isAdminAuthenticated()) return redirect()->to(site_url('admin/login'));
        $status = (string) $this->request->getPost('status');
        if (!in_array($status, ['valid', 'disabled'], true)) {
            session()->setFlashdata('admin_error', lang('Admin.licenseDetail.invalidStatus'));
            return redirect()->to(site_url('admin/licenses'));
        }
        db_connect()->table('licenses')->where('id', $id)->update(['status' => $status]);
        session()->setFlashdata('admin_message', lang('Admin.licenseDetail.statusUpdated'));
        return redirect()->to($this->request->getPost('return_to') === 'detail' ? site_url('admin/licenses/' . $id) : site_url('admin/licenses'));
    }

    private function isAdminAuthenticated(): bool
    {
        $id = (int) session()->get('admin_id');
        if ($id <= 0) {
            return false;
        }

        $admin = db_connect()->table('admin_users')->select('active, locale')->where('id', $id)->get()->getRowArray();
        if (! $admin || (int) ($admin['active'] ?? 1) !== 1) {
            session()->destroy();
            return false;
        }

        $locale = in_array($admin['locale'] ?? 'pt-BR', ['pt-BR', 'en'], true) ? ($admin['locale'] ?? 'pt-BR') : 'pt-BR';
        session()->set('admin_locale', $locale);
        service('language')->setLocale($locale);

        return true;
    }
    public function logout(): \CodeIgniter\HTTP\RedirectResponse
    {
        session()->destroy();
        return redirect()->to(site_url('admin/login'));
    }
}
