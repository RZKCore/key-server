<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Configurações e segurança | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.settings-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(280px,.8fr);gap:17px;align-items:start}.settings-stack{display:grid;gap:17px}.settings-form{display:grid;grid-template-columns:1fr 1fr auto;gap:9px;align-items:end}.settings-form label,.password-form label{display:grid;gap:6px;font-size:10px;font-weight:700;color:#59677c}.settings-form input,.password-form input{height:36px;padding:0 10px;border:1px solid var(--line);border-radius:8px;font:11px inherit}.admin-table{min-width:660px}.admin-table td{vertical-align:middle}.admin-state{font-size:10px;font-weight:750}.admin-state.on{color:#18845c}.admin-state.off{color:#a34c4c}.admin-actions{display:flex;gap:7px;align-items:center;flex-wrap:wrap}.password-form{display:flex;gap:6px;align-items:end}.password-form input{width:150px}.env-grid{display:grid;grid-template-columns:1fr 1fr;gap:9px}.env-item{padding:11px;border:1px solid #edf0f4;border-radius:8px}.env-item span{display:block;color:#8490a1;font-size:9px;text-transform:uppercase;letter-spacing:.06em}.env-item strong{display:block;margin-top:5px;color:#354257;font-size:11px;overflow-wrap:anywhere}@media(max-width:900px){.settings-grid{grid-template-columns:1fr}}@media(max-width:650px){.settings-form{grid-template-columns:1fr}.password-form{align-items:stretch;flex-direction:column}.password-form input{width:100%}.env-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php $initials = strtoupper(mb_substr((string) $username, 0, 1)); ?>
<div class="shell">
<aside class="sidebar" aria-label="Navegação principal">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption">Administração</span></div></div>
  <div class="nav-label">Workspace</div>
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span>Visão geral</a><a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span>Licenças</a><a href="<?= site_url('admin/activations') ?>"><span class="nav-icon">◎</span>Ativações</a><a href="<?= site_url('admin/logs') ?>"><span class="nav-icon">≡</span>Registros</a><a href="<?= site_url('admin/blocked-targets') ?>"><span class="nav-icon">⊘</span>Bloqueios</a><a href="<?= site_url('admin/theme') ?>"><span class="nav-icon">◈</span>Versões Dooplay</a><a href="<?= site_url('admin/integrations') ?>"><span class="nav-icon">⌘</span>API e integrações</a><a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span>Atualizações</a><a class="active" href="<?= site_url('admin/settings') ?>"><span class="nav-icon">⚙</span>Configurações</a></nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Usuários e informações operacionais.</div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none">Painel</a> <span aria-hidden="true">/</span> Configurações e segurança</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow">Administração do sistema</div><h1>Configurações e segurança</h1><p>Gerencie quem pode acessar o painel e confira o estado básico da hospedagem.</p></div><div class="version-pill"><span class="version-dot"></span><?= esc($environment['version']) ?></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <div class="settings-grid">
    <div class="settings-stack">
      <section class="panel"><div class="panel-head"><div><div class="section-kicker">Acesso ao painel</div><h2 class="panel-title">Administradores</h2><p class="panel-description">As senhas são armazenadas com hash. Use senhas com pelo menos 12 caracteres.</p></div></div>
        <form class="settings-form" method="post" action="<?= site_url('admin/settings/admins') ?>"><?= $csrf ?><label>Usuário<input name="username" required minlength="3" maxlength="40" pattern="[A-Za-z0-9_.-]+" autocomplete="off"></label><label>Senha inicial<input type="password" name="password" required minlength="12" autocomplete="new-password"></label><button class="primary" type="submit">Adicionar administrador</button></form>
        <div class="table-scroll" style="margin-top:16px"><table class="data-table admin-table"><thead><tr><th>Usuário</th><th>Criado em</th><th>Estado</th><th>Ações</th></tr></thead><tbody>
          <?php foreach ($admins as $admin): $isActive = (int) ($admin['active'] ?? 1) === 1; ?><tr><td><strong><?= esc($admin['username']) ?></strong><?= (int) $admin['id'] === (int) session()->get('admin_id') ? '<span class="subcell">Sua conta</span>' : '' ?></td><td><?= esc(date('d/m/Y', strtotime($admin['created_at']))) ?></td><td><span class="admin-state <?= $isActive ? 'on' : 'off' ?>"><?= $isActive ? 'Ativo' : 'Desativado' ?></span></td><td><div class="admin-actions"><form class="password-form" method="post" action="<?= site_url('admin/settings/admins/' . $admin['id']) ?>"><?= $csrf ?><input type="hidden" name="action" value="password"><label class="sr-only">Nova senha<input type="password" name="password" required minlength="12" placeholder="Nova senha" autocomplete="new-password"></label><button class="secondary" type="submit">Redefinir senha</button></form><form method="post" action="<?= site_url('admin/settings/admins/' . $admin['id']) ?>" onsubmit="return confirm('<?= $isActive ? 'Desativar' : 'Reativar' ?> este administrador?')"><?= $csrf ?><input type="hidden" name="action" value="toggle"><button class="<?= $isActive ? 'danger-button' : 'secondary' ?>" type="submit" <?= (int) $admin['id'] === (int) session()->get('admin_id') ? 'disabled title="Não é possível desativar sua própria conta"' : '' ?>><?= $isActive ? 'Desativar' : 'Reativar' ?></button></form></div></td></tr><?php endforeach ?>
        </tbody></table></div>
      </section>
    </div>
    <section class="panel"><div class="panel-head"><div><div class="section-kicker">Diagnóstico sem segredos</div><h2 class="panel-title">Ambiente</h2><p class="panel-description">Informações úteis para verificar compatibilidade e permissões.</p></div></div><div class="env-grid">
      <div class="env-item"><span>Key Server</span><strong><?= esc($environment['version']) ?></strong></div><div class="env-item"><span>PHP</span><strong><?= esc($environment['php']) ?></strong></div><div class="env-item"><span>CodeIgniter</span><strong><?= esc($environment['codeigniter']) ?></strong></div><div class="env-item"><span>Banco</span><strong><?= esc($environment['database']) ?></strong></div><div class="env-item"><span>Conexão segura</span><strong><?= $environment['https'] ? 'HTTPS' : 'HTTP' ?></strong></div><div class="env-item"><span>Escrita em writable</span><strong><?= $environment['writable'] ? 'Disponível' : 'Sem permissão' ?></strong></div>
    </div><p class="hint" style="margin-top:12px">Credenciais do banco, token da API e outros segredos não são exibidos nesta página.</p></section>
  </div>
</main>
</div>
</body>
</html>
