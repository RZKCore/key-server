<!doctype html>
<html lang="<?= esc(session()->get('admin_locale') ?? 'pt-BR') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>API e integrações | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.integration-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(280px,.9fr);gap:17px;align-items:start}.integration-stack{display:grid;gap:17px}.endpoint-row{display:flex;align-items:center;gap:9px;flex-wrap:wrap}.endpoint-value{font:11px ui-monospace,SFMono-Regular,Consolas,monospace;color:#3c4a60;overflow-wrap:anywhere}.token-field{display:flex;align-items:center;gap:8px;margin:13px 0}.token-field input{min-width:0;flex:1;height:38px;padding:0 11px;border:1px solid var(--line);border-radius:8px;background:#f8f9fb;color:#3d4b61;font:11px ui-monospace,SFMono-Regular,Consolas,monospace}.token-warning{display:flex;gap:8px;align-items:flex-start;padding:10px 12px;border:1px solid #f4dfb9;border-radius:9px;background:#fffaf0;color:#8a6426;font-size:10px;line-height:1.55}.token-warning strong{color:#74511b}.rotate-form{margin-top:12px}.rotate-form button{width:100%}.action-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-top:12px}.action-item{padding:10px;border:1px solid #edf0f4;border-radius:8px}.action-item code{font-size:10px;color:#48566b}.action-item small{display:block;font-size:10px;color:#8793a5;margin-top:4px}.code-block{position:relative;margin-top:10px;padding:13px;border-radius:9px;background:#111a2b;color:#dce5f3;overflow:auto;font:10px/1.6 ui-monospace,SFMono-Regular,Consolas,monospace;white-space:pre}.code-label{margin-top:14px;font-size:10px;font-weight:750;color:#6a778d;text-transform:uppercase;letter-spacing:.08em}.integration-logs .data-table{min-width:650px}.integration-logs .data-table td{padding-top:11px;padding-bottom:11px}.log-site{font:10px ui-monospace,SFMono-Regular,Consolas,monospace;color:#667489;overflow-wrap:anywhere}.event-action{font-size:10px;font-weight:700;color:#3c4a60}.event-result{font-size:10px;font-weight:700;color:#68758a}@media(max-width:850px){.integration-grid{grid-template-columns:1fr}}@media(max-width:560px){.action-list{grid-template-columns:1fr}.token-field{align-items:stretch;flex-wrap:wrap}.token-field input{flex-basis:100%}}
</style>
</head>
<body>
<?php
$initials = strtoupper(mb_substr((string) $username, 0, 1));
$actionLabels = ['activate_license' => 'Ativar licença', 'deactivate_license' => 'Desativar licença', 'check_license' => 'Validar licença', 'get_version' => 'Consultar versão', 'download_package' => 'Baixar pacote', 'admin_deactivate' => 'Liberação manual'];
?>
<div class="shell">
<aside class="sidebar" aria-label="Navegação principal">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption">Administração</span></div></div>
  <div class="nav-label">Workspace</div>
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span><?= lang('Admin.navigation.overview') ?></a><a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span><?= lang('Admin.navigation.licenses') ?></a><a href="<?= site_url('admin/activations') ?>"><span class="nav-icon">◎</span><?= lang('Admin.navigation.activations') ?></a><a href="<?= site_url('admin/logs') ?>"><span class="nav-icon">≡</span><?= lang('Admin.navigation.logs') ?></a><a href="<?= site_url('admin/blocked-targets') ?>"><span class="nav-icon">⊘</span><?= lang('Admin.navigation.blocked') ?></a><a href="<?= site_url('admin/theme') ?>"><span class="nav-icon">◈</span><?= lang('Admin.navigation.theme') ?></a><a class="active" href="<?= site_url('admin/integrations') ?>"><span class="nav-icon">⌘</span><?= lang('Admin.navigation.integrations') ?></a><a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span><?= lang('Admin.navigation.updates') ?></a><a href="<?= site_url('admin/settings') ?>"><span class="nav-icon">⚙</span><?= lang('Admin.navigation.settings') ?></a>
</nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Conecte ferramentas externas com autenticação Bearer.</div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none">Painel</a> <span aria-hidden="true">/</span> API e integrações</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow">Desenvolvedores</div><h1>API e integrações</h1><p>Configure chamadas administrativas e acompanhe atividade recente.</p></div><div class="version-pill"><span class="version-dot"></span>Bearer token</div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <div class="integration-grid">
    <div class="integration-stack">
      <section class="panel"><div class="panel-head"><div><div class="section-kicker">Acesso administrativo</div><h2 class="panel-title">Endpoint e token</h2><p class="panel-description">Use HTTPS e envie o token no cabeçalho de autorização.</p></div></div>
        <div class="endpoint-row"><strong>Endpoint</strong><code class="endpoint-value" id="endpointValue"><?= esc($endpoint) ?></code><button class="secondary" type="button" id="copyEndpoint">Copiar</button></div>
        <form id="tokenFetchForm" method="post" action="<?= site_url('admin/integrations/token') ?>" hidden><?= $csrf ?></form>
        <div class="token-field"><input id="apiToken" type="password" value="" readonly placeholder="Token oculto; clique em Mostrar ou Copiar" aria-label="Token administrativo"><button class="quiet" type="button" id="toggleToken">Mostrar</button><button class="secondary" type="button" id="copyToken">Copiar token</button></div>
        <div class="token-warning"><span>!</span><span><strong>Token privilegiado:</strong> permite criar, renovar, ativar e desativar licenças. A rotação invalida imediatamente o token antigo.</span></div>
        <form class="rotate-form" method="post" action="<?= site_url('admin/integrations/rotate') ?>" onsubmit="return confirm('Rotacionar o token agora? O token atual será invalidado imediatamente e todas as integrações precisarão ser atualizadas.')"><?= $csrf ?><button class="danger-button" type="submit">↻&nbsp; Rotacionar token</button></form>
      </section>
      <section class="panel"><div class="panel-head"><div><div class="section-kicker">Operações disponíveis</div><h2 class="panel-title">Ações administrativas</h2><p class="panel-description">Todas as chamadas exigem <code>Authorization: Bearer &lt;token&gt;</code>.</p></div></div><div class="action-list"><div class="action-item"><code>create</code><small>Cria uma licença; aceita limite e duração em dias.</small></div><div class="action-item"><code>renew</code><small>Adiciona dias à licença e a reativa.</small></div><div class="action-item"><code>disable</code><small>Desativa o acesso da chave informada.</small></div><div class="action-item"><code>enable</code><small>Ativa a chave informada.</small></div></div>
        <div class="code-label">Exemplo da chamada</div><pre class="code-block">POST <?= esc($endpoint) ?>
Authorization: Bearer &lt;SEU_TOKEN&gt;
Content-Type: application/json

{"action":"create","license_limit":1,"days":365}</pre>
        <div class="code-label">Resposta de sucesso</div><pre class="code-block">{"ok":true,"license_key":"DOO-...","license_limit":1,"expires_at":"AAAA-MM-DD 23:59:59"}</pre>
        <p class="hint">Ações compatíveis com formulários também podem enviar <code>application/x-www-form-urlencoded</code>. O corpo máximo é 16 KB.</p>
      </section>
    </div>
    <section class="panel integration-logs"><div class="panel-head"><div><div class="section-kicker">Atividade da API</div><h2 class="panel-title">Respostas recentes</h2><p class="panel-description">Últimas chamadas registradas pelo servidor.</p></div><a class="secondary" href="<?= site_url('admin/logs') ?>">Abrir registros&nbsp; →</a></div><div class="table-scroll"><table class="data-table"><thead><tr><th>Data</th><th>Ação</th><th>Chave</th><th>Domínio</th><th>Resultado</th></tr></thead><tbody>
      <?php foreach ($logs as $log): ?><tr><td><?= esc(date('d/m/Y H:i', strtotime($log['created_at']))) ?></td><td><span class="event-action"><?= esc($actionLabels[$log['action']] ?? $log['action']) ?></span></td><td><code><?= esc($log['license_key']) ?></code></td><td><span class="log-site"><?= esc($log['site_url'] ?: '—') ?></span></td><td><span class="event-result"><?= esc($log['status']) ?></span></td></tr><?php endforeach ?>
      <?php if (! $logs): ?><tr><td colspan="5" class="empty-state"><strong>Nenhuma chamada registrada</strong>A atividade da API aparecerá aqui.</td></tr><?php endif ?>
    </tbody></table></div></section>
  </div>
</main>
</div>
<script>
const tokenInput=document.getElementById('apiToken'),fetchForm=document.getElementById('tokenFetchForm'),csrfInput=fetchForm.querySelector('input[name="<?= esc($csrfName) ?>"]');
async function loadToken(){if(tokenInput.value)return tokenInput.value;const response=await fetch(fetchForm.action,{method:'POST',body:new FormData(fetchForm),headers:{'Accept':'application/json'}});const data=await response.json();if(!response.ok||!data.ok)throw new Error('Não foi possível carregar o token.');tokenInput.value=data.token;csrfInput.value=data.csrf;return data.token}
document.getElementById('toggleToken').addEventListener('click',async event=>{const button=event.currentTarget;try{if(!tokenInput.value)await loadToken();const visible=tokenInput.type==='text';tokenInput.type=visible?'password':'text';button.textContent=visible?'Mostrar':'Ocultar'}catch{button.textContent='Falha ao carregar'}});
document.getElementById('copyToken').addEventListener('click',async event=>{const button=event.currentTarget;try{await navigator.clipboard.writeText(await loadToken());const old=button.textContent;button.textContent='Copiado';setTimeout(()=>button.textContent=old,1300)}catch{button.textContent='Falha ao copiar'}});
document.getElementById('copyEndpoint').addEventListener('click',async event=>{const button=event.currentTarget;try{await navigator.clipboard.writeText(document.getElementById('endpointValue').textContent.trim());const old=button.textContent;button.textContent='Copiado';setTimeout(()=>button.textContent=old,1300)}catch{button.textContent='Falha ao copiar'}});
</script>
</body>
</html>
