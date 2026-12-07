<?php

namespace App\Controllers;

use CodeIgniter\Controller;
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
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');
        $user = db_connect()->table('admin_users')->where('username', $username)->get()->getRowArray();

        if (!$user || !password_verify($password, $user['password_hash'])) {
            return view('admin/login', ['csrf' => csrf_field(), 'error' => 'Usuário ou senha inválidos.']);
        }

        session()->regenerate(true);
        session()->set(['admin_id' => (int) $user['id'], 'admin_username' => $user['username']]);
        return redirect()->to(site_url('admin'));
    }

    public function index(): string|\CodeIgniter\HTTP\RedirectResponse
    {
        if (!session()->get('admin_id')) {
            return redirect()->to(site_url('admin/login'));
        }

        $db = db_connect();
        $updates = $db->tableExists('keyserver_updates')
            ? $db->table('keyserver_updates')->orderBy('id', 'DESC')->limit(10)->get()->getResultArray()
            : [];
        return view('admin/dashboard', [
            'username' => session()->get('admin_username'),
            'licenses' => $db->table('licenses')->countAllResults(),
            'active' => $db->table('licenses')->where('status', 'valid')->countAllResults(),
            'sites' => $db->table('license_sites')->countAllResults(),
            'recentLicenses' => $db->table('licenses')->orderBy('id', 'DESC')->limit(50)->get()->getResultArray(),
            'apiToken' => (string) ($db->table('app_settings')->where('setting_key', 'api_token')->get()->getRow('setting_value') ?? ''),
            'csrf' => csrf_field(),
            'version' => trim((string) @file_get_contents(ROOTPATH . 'VERSION')) ?: 'desconhecida',
            'updates' => $updates,
        ]);
    }

    public function applyUpdate(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!session()->get('admin_id')) return redirect()->to(site_url('admin/login'));

        $upload = $this->request->getFile('package');
        if ($upload === null) {
            session()->setFlashdata('admin_error', 'Selecione o pacote ZIP da atualização.');
            return redirect()->to(site_url('admin'));
        }

        try {
            $result = (new UpdateManager())->apply($upload);
            $message = 'Key Server atualizado para ' . $result['version'] . '. Arquivos substituídos: ' . $result['files'] . '. Backup: ' . $result['backup'] . '.';
            if ($result['migrations'] !== []) {
                $message .= ' Migrações: ' . implode(', ', $result['migrations']) . '.';
            }
            session()->setFlashdata('admin_message', $message);
        } catch (\Throwable $exception) {
            log_message('error', 'Falha na atualização do Key Server: {message}', ['message' => $exception->getMessage()]);
            session()->setFlashdata('admin_error', $exception->getMessage());
        }

        return redirect()->to(site_url('admin'));
    }

    public function createLicense(): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!session()->get('admin_id')) return redirect()->to(site_url('admin/login'));

        $key = trim((string) $this->request->getPost('license_key'));
        $limit = filter_var($this->request->getPost('license_limit'), FILTER_VALIDATE_INT);
        $days = filter_var($this->request->getPost('days'), FILTER_VALIDATE_INT);
        if ($key === '') $key = 'DOO-' . strtoupper(bin2hex(random_bytes(16)));
        if (strlen($key) > 128 || preg_match('/[\x00-\x1F\x7F]/', $key) || $limit === false || $limit < 0 || $days === false || $days < 0 || $days > 36500) {
            session()->setFlashdata('admin_error', 'Confira a chave, o limite e a duração informados.');
            return redirect()->to(site_url('admin'));
        }
        $expiry = $days > 0 ? date('Y-m-d 23:59:59', strtotime('+' . $days . ' days')) : null;
        try {
            db_connect()->table('licenses')->insert([
                'license_key' => $key,
                'status' => 'valid',
                'license_limit' => $limit,
                'expires_at' => $expiry,
                'customer_name' => mb_substr(trim((string) $this->request->getPost('customer_name')), 0, 128),
                'customer_email' => mb_substr(trim((string) $this->request->getPost('customer_email')), 0, 160),
                'payment_id' => mb_substr(trim((string) $this->request->getPost('payment_id')), 0, 64),
            ]);
            session()->setFlashdata('admin_message', 'Licença criada: ' . $key);
        } catch (\Throwable) {
            session()->setFlashdata('admin_error', 'A chave informada já existe ou não pôde ser criada.');
        }
        return redirect()->to(site_url('admin'));
    }

    public function setLicenseStatus(int $id): \CodeIgniter\HTTP\RedirectResponse
    {
        if (!session()->get('admin_id')) return redirect()->to(site_url('admin/login'));
        $status = (string) $this->request->getPost('status');
        if (!in_array($status, ['valid', 'disabled'], true)) {
            session()->setFlashdata('admin_error', 'Estado de licença inválido.');
            return redirect()->to(site_url('admin'));
        }
        db_connect()->table('licenses')->where('id', $id)->update(['status' => $status]);
        session()->setFlashdata('admin_message', 'Estado da licença atualizado.');
        return redirect()->to(site_url('admin'));
    }

    public function logout(): \CodeIgniter\HTTP\RedirectResponse
    {
        session()->destroy();
        return redirect()->to(site_url('admin/login'));
    }
}
