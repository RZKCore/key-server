<!doctype html>
<html lang="<?= esc(session()->get('admin_locale') ?? 'pt-BR') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Licença <?= esc($license['license_key']) ?> | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.detail-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(270px,.75fr);gap:17px;align-items:start}.detail-stack{display:grid;gap:17px}.license-hero{display:flex;align-items:flex-start;justify-content:space-between;gap:15px}.key-value{font:700 15px ui-monospace,SFMono-Regular,Consolas,monospace;color:#344258;overflow-wrap:anywhere;margin-top:6px}.key-actions{display:flex;gap:7px}.detail-stats{display:grid;grid-template-columns:repeat(3,1fr);gap:10px;margin-top:18px}.detail-stat{padding:11px;border:1px solid #edf0f4;border-radius:9px}.detail-stat-label{font-size:10px;color:#8995a7}.detail-stat-value{font-size:15px;font-weight:750;margin-top:4px;color:#344258}.detail-fields{display:grid;grid-template-columns:1fr 1fr;gap:13px}.detail-fields .full{grid-column:1/-1}.detail-actions{display:flex;gap:8px;flex-wrap:wrap;margin-top:15px}.detail-actions form{display:inline-flex}.event-status{font-size:10px;font-weight:700;color:#647287}.event-action{font-size:11px;font-weight:700;color:#39465a}.site-url{font:11px ui-monospace,SFMono-Regular,Consolas,monospace;overflow-wrap:anywhere;color:#46546a}.renew-form{display:flex;gap:9px;align-items:flex-end;margin-top:13px}.renew-form .field{flex:1;margin:0}.renew-hint{font-size:10px;color:#909bad;margin-top:9px}.detail-title-row{display:flex;align-items:center;gap:10px;flex-wrap:wrap}.detail-muted{font-size:11px;color:#8b97a8}.event-table .data-table{min-width:590px}@media(max-width:850px){.detail-grid{grid-template-columns:1fr}}@media(max-width:560px){.detail-stats{grid-template-columns:1fr}.detail-fields{grid-template-columns:1fr}.detail-fields .full{grid-column:auto}.license-hero{flex-direction:column}.renew-form{align-items:stretch;flex-direction:column}.renew-form .primary{width:100%}}
</style>
</head>
<body>
<?php
$initials = strtoupper(mb_substr((string) $username, 0, 1));
$status = (string) $license['status'];
$statusLabels = ['valid' => 'Válida', 'disabled' => 'Desativada', 'inactive' => 'Inativa', 'expired' => 'Expirada'];
$statusClass = in_array($status, ['valid', 'disabled', 'inactive', 'expired'], true) ? $status : 'other';
?>
<div class="shell">
<aside class="sidebar" aria-label="Navegação principal">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption">Administração</span></div></div>
  <div class="nav-label">Workspace</div>
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span><?= lang('Admin.navigation.overview') ?></a><a class="active" href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span><?= lang('Admin.navigation.licenses') ?></a><a href="<?= site_url('admin/activations') ?>"><span class="nav-icon">◎</span><?= lang('Admin.navigation.activations') ?></a><a href="<?= site_url('admin/logs') ?>"><span class="nav-icon">≡</span><?= lang('Admin.navigation.logs') ?></a><a href="<?= site_url('admin/blocked-targets') ?>"><span class="nav-icon">⊘</span><?= lang('Admin.navigation.blocked') ?></a><a href="<?= site_url('admin/theme') ?>"><span class="nav-icon">◈</span><?= lang('Admin.navigation.theme') ?></a><a href="<?= site_url('admin/integrations') ?>"><span class="nav-icon">⌘</span><?= lang('Admin.navigation.integrations') ?></a><a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span><?= lang('Admin.navigation.updates') ?></a><a href="<?= site_url('admin/settings') ?>"><span class="nav-icon">⚙</span><?= lang('Admin.navigation.settings') ?></a>
</nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Detalhes da licença e atividade associada.</div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none">Painel</a> <span>/</span> <a href="<?= site_url('admin/licenses') ?>" style="color:inherit;text-decoration:none"><?= lang('Admin.navigation.licenses') ?></a> <span>/</span> Detalhe</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <section class="page-heading"><div><div class="eyebrow">Ficha da licença</div><div class="detail-title-row"><h1><?= esc($license['customer_name'] ?: 'Cliente sem nome') ?></h1><span class="status status-<?= esc($statusClass) ?>"><?= esc($statusLabels[$status] ?? ucfirst($status)) ?></span></div><p><?= esc($license['customer_email'] ?: 'Sem e-mail cadastrado') ?></p></div><div class="version-pill"><span class="version-dot"></span><?= esc($version) ?></div></section>

  <div class="detail-grid">
    <div class="detail-stack">
      <section class="panel">
        <div class="license-hero"><div><div class="section-kicker">Chave de licença</div><div class="key-value" id="licenseKey"><?= esc($license['license_key']) ?></div></div><div class="key-actions"><button class="secondary" type="button" id="copyLicenseKey">⧉&nbsp; Copiar chave</button></div></div>
        <div class="detail-stats"><div class="detail-stat"><div class="detail-stat-label">Sites em uso</div><div class="detail-stat-value"><?= esc($siteCount) ?><?= (int) $license['license_limit'] > 0 ? ' / ' . esc($license['license_limit']) : ' / Ilimitado' ?></div></div><div class="detail-stat"><div class="detail-stat-label">Ativações restantes</div><div class="detail-stat-value"><?= $remaining === null ? 'Ilimitadas' : esc($remaining) ?></div></div><div class="detail-stat"><div class="detail-stat-label">Criada em</div><div class="detail-stat-value"><?= esc(date('d/m/Y', strtotime($license['created_at']))) ?></div></div></div>
        <div class="detail-actions"><form method="post" action="<?= site_url('admin/licenses/' . $license['id'] . '/status') ?>" onsubmit="return confirm('Confirmar alteração do acesso desta licença?')"><?= $csrf ?><input type="hidden" name="return_to" value="detail"><input type="hidden" name="status" value="<?= $license['status'] === 'disabled' ? 'valid' : 'disabled' ?>"><button class="<?= $license['status'] === 'disabled' ? 'secondary' : 'danger-button' ?>" type="submit"><?= $license['status'] === 'disabled' ? '✓&nbsp; Ativar licença' : '⊘&nbsp; Desativar licença' ?></button></form></div>
      </section>

      <section class="panel"><div class="panel-head"><div><div class="section-kicker">Dados do cliente</div><h2 class="panel-title">Informações da licença</h2><p class="panel-description">Atualize os dados de contato e a referência do pedido.</p></div></div>
        <form method="post" action="<?= site_url('admin/licenses/' . $license['id'] . '/edit') ?>"><?= $csrf ?><div class="detail-fields"><div class="field"><label for="customer_name">Nome do cliente</label><input id="customer_name" name="customer_name" maxlength="128" value="<?= esc($license['customer_name']) ?>"></div><div class="field"><label for="customer_email">E-mail</label><input id="customer_email" name="customer_email" type="email" maxlength="160" value="<?= esc($license['customer_email']) ?>"></div><div class="field"><label for="license_limit">Limite de sites</label><input id="license_limit" name="license_limit" type="number" min="0" max="2147483647" required value="<?= esc($license['license_limit']) ?>"><div class="hint">Use 0 para permitir sites ilimitados.</div></div><div class="field"><label for="payment_id">Referência do pagamento</label><input id="payment_id" name="payment_id" maxlength="64" value="<?= esc($license['payment_id']) ?>"></div></div><div class="form-footer"><span class="hint">A chave da licença não muda ao editar estes dados.</span><button class="primary" type="submit">Salvar alterações</button></div></form>
      </section>

      <section class="panel event-table"><div class="panel-head"><div><div class="section-kicker">Histórico</div><h2 class="panel-title">Chamadas recentes</h2><p class="panel-description">Atividade registrada para esta chave.</p></div></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Data</th><th>Ação</th><th>Site</th><th>Resultado</th></tr></thead><tbody>
        <?php foreach ($logs as $log): ?><tr><td><?= esc(date('d/m/Y H:i', strtotime($log['created_at']))) ?></td><td><span class="event-action"><?= esc($log['action']) ?></span></td><td><span class="site-url"><?= esc($log['site_url'] ?: '—') ?></span></td><td><span class="event-status"><?= esc($log['status']) ?></span></td></tr><?php endforeach ?>
        <?php if (! $logs): ?><tr><td colspan="4" class="empty-state"><strong>Sem chamadas registradas</strong>As solicitações do tema aparecerão aqui.</td></tr><?php endif ?>
      </tbody></table></div></section>
    </div>

    <div class="detail-stack">
      <section class="panel"><div class="panel-head"><div><div class="section-kicker">Validade</div><h2 class="panel-title">Renovar licença</h2><p class="panel-description">A renovação estende a data atual ou começa a partir de hoje se já expirou.</p></div></div><div class="detail-stat"><div class="detail-stat-label">Expiração atual</div><div class="detail-stat-value"><?= esc($license['expires_at'] ? date('d/m/Y', strtotime($license['expires_at'])) : 'Vitalícia') ?></div></div><form class="renew-form" method="post" action="<?= site_url('admin/licenses/' . $license['id'] . '/renew') ?>" onsubmit="return confirm('Confirmar renovação desta licença?')"><?= $csrf ?><div class="field"><label for="renew_days">Adicionar dias</label><input id="renew_days" name="days" type="number" min="1" max="36500" value="30" required></div><button class="primary" type="submit">Renovar</button></form><p class="renew-hint">A licença será ativada novamente ao renovar.</p></section>

      <section class="panel"><div class="panel-head"><div><div class="section-kicker">Ativações</div><h2 class="panel-title">Sites vinculados</h2><p class="panel-description"><?= esc($siteCount) ?> site(s) usam esta licença.</p></div></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Domínio</th><th>Ativado em</th></tr></thead><tbody>
        <?php foreach ($sites as $site): ?><tr><td><span class="site-url"><?= esc($site['site_url']) ?></span></td><td><?= esc(date('d/m/Y', strtotime($site['activated_at']))) ?></td></tr><?php endforeach ?>
        <?php if (! $sites): ?><tr><td colspan="2" class="empty-state"><strong>Nenhum site ativado</strong>A primeira ativação aparecerá aqui.</td></tr><?php endif ?>
      </tbody></table></div></section>

      <section class="panel"><div class="section-kicker">Dados técnicos</div><h2 class="panel-title">Identificadores</h2><div class="history"><div class="history-row"><div><div class="history-version">ID da licença</div><div class="history-meta">Registro interno</div></div><span class="history-count">#<?= esc($license['id']) ?></span></div><div class="history-row"><div><div class="history-version">Limite de ativações</div><div class="history-meta">0 significa ilimitado</div></div><span class="history-count"><?= esc($license['license_limit']) ?></span></div><div class="history-row"><div><div class="history-version">Pagamento</div><div class="history-meta">Referência informada</div></div><span class="history-count"><?= esc($license['payment_id'] ?: '—') ?></span></div></div></section>
    </div>
  </div>
</main>
</div>
<script>document.getElementById('copyLicenseKey').addEventListener('click',async event=>{const button=event.currentTarget;try{await navigator.clipboard.writeText(document.getElementById('licenseKey').textContent.trim());const old=button.innerHTML;button.textContent='Copiada';setTimeout(()=>button.innerHTML=old,1200)}catch{button.title='Não foi possível copiar automaticamente'}});</script>
</body>
</html>
