<!doctype html>
<html lang="<?= esc(session()->get('admin_locale') ?? 'pt-BR') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title><?= esc(lang('Admin.integrations.title')) ?> | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.integration-grid{display:grid;grid-template-columns:minmax(0,1.1fr) minmax(280px,.9fr);gap:17px;align-items:start}.integration-stack{display:grid;gap:17px}.endpoint-row{display:flex;align-items:center;gap:9px;flex-wrap:wrap}.endpoint-value{font:11px ui-monospace,SFMono-Regular,Consolas,monospace;color:#3c4a60;overflow-wrap:anywhere}.token-field{display:flex;align-items:center;gap:8px;margin:13px 0}.token-field input{min-width:0;flex:1;height:38px;padding:0 11px;border:1px solid var(--line);border-radius:8px;background:#f8f9fb;color:#3d4b61;font:11px ui-monospace,SFMono-Regular,Consolas,monospace}.token-warning{display:flex;gap:8px;align-items:flex-start;padding:10px 12px;border:1px solid #f4dfb9;border-radius:9px;background:#fffaf0;color:#8a6426;font-size:10px;line-height:1.55}.token-warning strong{color:#74511b}.rotate-form{margin-top:12px}.rotate-form button{width:100%}.action-list{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;margin-top:12px}.action-item{padding:10px;border:1px solid #edf0f4;border-radius:8px}.action-item code{font-size:10px;color:#48566b}.action-item small{display:block;font-size:10px;color:#8793a5;margin-top:4px}.code-block{position:relative;margin-top:10px;padding:13px;border-radius:9px;background:#111a2b;color:#dce5f3;overflow:auto;font:10px/1.6 ui-monospace,SFMono-Regular,Consolas,monospace;white-space:pre}.code-label{margin-top:14px;font-size:10px;font-weight:750;color:#6a778d;text-transform:uppercase;letter-spacing:.08em}.integration-logs .data-table{min-width:650px}.integration-logs .data-table td{padding-top:11px;padding-bottom:11px}.log-site{font:10px ui-monospace,SFMono-Regular,Consolas,monospace;color:#667489;overflow-wrap:anywhere}.event-action{font-size:10px;font-weight:700;color:#3c4a60}.event-result{font-size:10px;font-weight:700;color:#68758a}@media(max-width:850px){.integration-grid{grid-template-columns:1fr}}@media(max-width:560px){.action-list{grid-template-columns:1fr}.token-field{align-items:stretch;flex-wrap:wrap}.token-field input{flex-basis:100%}}
</style>
</head>
<body>
<?php
$initials = strtoupper(mb_substr((string) $username, 0, 1));
$actionLabels = lang('Admin.integrations.actionLabels');
?>
<div class="shell">
<aside class="sidebar" aria-label="<?= esc(lang('Admin.common.primaryNavigation')) ?>">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption"><?= lang('Admin.common.adminPanel') ?></span></div></div>
  <div class="nav-label"><?= lang('Admin.dashboard.workspace') ?></div>
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span><?= lang('Admin.navigation.overview') ?></a><a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span><?= lang('Admin.navigation.licenses') ?></a><a href="<?= site_url('admin/activations') ?>"><span class="nav-icon">◎</span><?= lang('Admin.navigation.activations') ?></a><a href="<?= site_url('admin/logs') ?>"><span class="nav-icon">≡</span><?= lang('Admin.navigation.logs') ?></a><a href="<?= site_url('admin/blocked-targets') ?>"><span class="nav-icon">⊘</span><?= lang('Admin.navigation.blocked') ?></a><a href="<?= site_url('admin/theme') ?>"><span class="nav-icon">◈</span><?= lang('Admin.navigation.theme') ?></a><a class="active" href="<?= site_url('admin/integrations') ?>"><span class="nav-icon">⌘</span><?= lang('Admin.navigation.integrations') ?></a><a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span><?= lang('Admin.navigation.updates') ?></a>
</nav>
  <div class="sidebar-bottom"><strong>Key Server</strong><?= lang('Admin.integrations.sidebar') ?></div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none"><?= lang('Admin.integrations.dashboard') ?></a> <span aria-hidden="true">/</span> <?= lang('Admin.integrations.title') ?></div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit"><?= lang('Admin.common.logout') ?>&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow"><?= lang('Admin.integrations.eyebrow') ?></div><h1><?= lang('Admin.integrations.title') ?></h1><p><?= lang('Admin.integrations.description') ?></p></div><div class="version-pill"><span class="version-dot"></span><?= lang('Admin.integrations.bearer') ?></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <div class="integration-grid">
    <div class="integration-stack">
      <section class="panel"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.integrations.adminAccess') ?></div><h2 class="panel-title"><?= lang('Admin.integrations.endpointToken') ?></h2><p class="panel-description"><?= lang('Admin.integrations.httpsHint') ?></p></div></div>
        <div class="endpoint-row"><strong><?= lang('Admin.integrations.endpoint') ?></strong><code class="endpoint-value" id="endpointValue"><?= esc($endpoint) ?></code><button class="secondary" type="button" id="copyEndpoint"><?= lang('Admin.integrations.copy') ?></button></div>
        <form id="tokenFetchForm" method="post" action="<?= site_url('admin/integrations/token') ?>" hidden><?= $csrf ?></form>
        <div class="token-field"><input id="apiToken" type="password" value="" readonly placeholder="<?= esc(lang('Admin.integrations.hiddenToken')) ?>" aria-label="<?= esc(lang('Admin.integrations.adminToken')) ?>"><button class="quiet" type="button" id="toggleToken"><?= lang('Admin.integrations.show') ?></button><button class="secondary" type="button" id="copyToken"><?= lang('Admin.integrations.copyToken') ?></button></div>
        <div class="token-warning"><span>!</span><span><strong><?= lang('Admin.integrations.privileged') ?></strong> <?= lang('Admin.integrations.privilegeHint') ?></span></div>
        <form class="rotate-form" method="post" action="<?= site_url('admin/integrations/rotate') ?>" onsubmit="return confirm('<?= esc(lang('Admin.integrations.rotateConfirm'), 'js') ?>')"><?= $csrf ?><button class="danger-button" type="submit">↻&nbsp; <?= lang('Admin.integrations.rotate') ?></button></form>
      </section>
      <section class="panel"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.integrations.operations') ?></div><h2 class="panel-title"><?= lang('Admin.integrations.actions') ?></h2><p class="panel-description"><?= lang('Admin.integrations.bearerRequired') ?> <code>Authorization: Bearer &lt;token&gt;</code>.</p></div></div><div class="action-list"><div class="action-item"><code>create</code><small><?= lang('Admin.integrations.create') ?></small></div><div class="action-item"><code>renew</code><small><?= lang('Admin.integrations.renew') ?></small></div><div class="action-item"><code>disable</code><small><?= lang('Admin.integrations.disable') ?></small></div><div class="action-item"><code>enable</code><small><?= lang('Admin.integrations.enable') ?></small></div></div>
        <div class="code-label"><?= lang('Admin.integrations.requestExample') ?></div><pre class="code-block">POST <?= esc($endpoint) ?>
Authorization: Bearer &lt;SEU_TOKEN&gt;
Content-Type: application/json

{"action":"create","license_limit":1,"days":365}</pre>
        <div class="code-label"><?= lang('Admin.integrations.successResponse') ?></div><pre class="code-block">{"ok":true,"license_key":"DOO-...","license_limit":1,"expires_at":"AAAA-MM-DD 23:59:59"}</pre>
        <p class="hint"><?= lang('Admin.integrations.formHint') ?> <code>application/x-www-form-urlencoded</code>. <?= lang('Admin.integrations.bodyMax') ?></p>
      </section>
    </div>
    <section class="panel integration-logs"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.integrations.activity') ?></div><h2 class="panel-title"><?= lang('Admin.integrations.recentResponses') ?></h2><p class="panel-description"><?= lang('Admin.integrations.latestCalls') ?></p></div><a class="secondary" href="<?= site_url('admin/logs') ?>"><?= lang('Admin.integrations.openLogs') ?>&nbsp; →</a></div><div class="table-scroll"><table class="data-table"><thead><tr><th><?= lang('Admin.logs.date') ?></th><th><?= lang('Admin.logs.action') ?></th><th><?= lang('Admin.integrations.key') ?></th><th><?= lang('Admin.integrations.domain') ?></th><th><?= lang('Admin.integrations.result') ?></th></tr></thead><tbody>
      <?php foreach ($logs as $log): ?><tr><td><?= esc(date('d/m/Y H:i', strtotime($log['created_at']))) ?></td><td><span class="event-action"><?= esc($actionLabels[$log['action']] ?? $log['action']) ?></span></td><td><code><?= esc($log['license_key']) ?></code></td><td><span class="log-site"><?= esc($log['site_url'] ?: '—') ?></span></td><td><span class="event-result"><?= esc($log['status']) ?></span></td></tr><?php endforeach ?>
      <?php if (! $logs): ?><tr><td colspan="5" class="empty-state"><strong><?= lang('Admin.integrations.noCalls') ?></strong><?= lang('Admin.integrations.activityWillAppear') ?></td></tr><?php endif ?>
    </tbody></table></div></section>
  </div>
</main>
</div>
<script>
const tokenInput=document.getElementById('apiToken'),fetchForm=document.getElementById('tokenFetchForm'),csrfInput=fetchForm.querySelector('input[name="<?= esc($csrfName) ?>"]');
async function loadToken(){if(tokenInput.value)return tokenInput.value;const response=await fetch(fetchForm.action,{method:'POST',body:new FormData(fetchForm),headers:{'Accept':'application/json'}});const data=await response.json();if(!response.ok||!data.ok)throw new Error(<?= json_encode(lang('Admin.integrations.loadFailed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>);tokenInput.value=data.token;csrfInput.value=data.csrf;return data.token}
document.getElementById('toggleToken').addEventListener('click',async event=>{const button=event.currentTarget;try{if(!tokenInput.value)await loadToken();const visible=tokenInput.type==='text';tokenInput.type=visible?'password':'text';button.textContent=visible?<?= json_encode(lang('Admin.integrations.show'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>:<?= json_encode(lang('Admin.integrations.hide'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>}catch{button.textContent=<?= json_encode(lang('Admin.integrations.tokenLoadFailed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>}});
document.getElementById('copyToken').addEventListener('click',async event=>{const button=event.currentTarget;try{await navigator.clipboard.writeText(await loadToken());const old=button.textContent;button.textContent=<?= json_encode(lang('Admin.integrations.copied'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;setTimeout(()=>button.textContent=old,1300)}catch{button.textContent=<?= json_encode(lang('Admin.integrations.copyFailed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>}});
document.getElementById('copyEndpoint').addEventListener('click',async event=>{const button=event.currentTarget;try{await navigator.clipboard.writeText(document.getElementById('endpointValue').textContent.trim());const old=button.textContent;button.textContent=<?= json_encode(lang('Admin.integrations.copied'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;setTimeout(()=>button.textContent=old,1300)}catch{button.textContent=<?= json_encode(lang('Admin.integrations.copyFailed'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>}});
</script>
</body>
</html>
