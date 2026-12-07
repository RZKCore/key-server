<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Visão geral | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
</head>
<body>
<?php
$initials = strtoupper(mb_substr((string) $username, 0, 1));
$statusLabels = ['valid' => 'Válida', 'disabled' => 'Desativada', 'inactive' => 'Inativa', 'expired' => 'Expirada'];
?>
<div class="shell">
<aside class="sidebar" aria-label="Navegação principal">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption">Administração</span></div></div>
  <div class="nav-label">Workspace</div>
  <nav class="nav">
    <a class="active" href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span>Visão geral</a>
    <a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span>Licenças</a>
    <a href="#atualizacoes"><span class="nav-icon">↻</span>Atualizações</a>
    <a href="#integracao"><span class="nav-icon">⌘</span>Integração API</a>
  </nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Gerencie licenças e versões do seu servidor.</div>
</aside>
<main class="main" id="inicio">
  <header class="topbar"><div class="crumb">Painel <span aria-hidden="true">/</span> Visão geral</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow">Workspace</div><h1>Visão geral</h1><p>Resumo do servidor, das licenças e das atualizações recentes.</p></div><div class="version-pill"><span class="version-dot"></span>Key Server <?= esc($version) ?></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <section class="stats" aria-label="Indicadores">
    <article class="stat"><div><div class="stat-label">Total de licenças</div><div class="stat-value"><?= esc($licenses) ?></div><div class="stat-note">Chaves cadastradas</div></div><div class="stat-icon">▤</div></article>
    <article class="stat"><div><div class="stat-label">Licenças válidas</div><div class="stat-value"><?= esc($active) ?></div><div class="stat-note">Ativas e dentro da validade</div></div><div class="stat-icon">✓</div></article>
    <article class="stat"><div><div class="stat-label">Sites ativados</div><div class="stat-value"><?= esc($sites) ?></div><div class="stat-note">Ativações registradas</div></div><div class="stat-icon">◎</div></article>
  </section>
  <div class="layout">
    <section class="panel">
      <div class="panel-head"><div><div class="section-kicker">Últimas alterações</div><h2 class="panel-title">Licenças recentes</h2><p class="panel-description">As oito licenças mais recentes no servidor.</p></div><a class="secondary" href="<?= site_url('admin/licenses') ?>">Ver todas&nbsp; →</a></div>
      <div class="table-scroll"><table class="data-table"><thead><tr><th>Licença / Cliente</th><th>Estado</th><th>Limite</th><th>Validade</th></tr></thead><tbody>
      <?php foreach ($recentLicenses as $license): ?>
        <?php $status = (string) $license['status']; if ($status === 'valid' && ! empty($license['expires_at']) && strtotime($license['expires_at']) < time()) $status = 'expired'; $statusClass = in_array($status, ['valid','disabled','inactive','expired'], true) ? $status : 'other'; ?>
        <tr><td><span class="license-key"><?= esc($license['license_key']) ?></span><span class="subcell customer"><?= esc($license['customer_name'] ?: 'Sem cliente') ?></span></td><td><span class="status status-<?= esc($statusClass) ?>"><?= esc($statusLabels[$status] ?? ucfirst($status)) ?></span></td><td><?= esc($license['license_limit'] === '0' ? 'Ilimitado' : $license['license_limit']) ?></td><td><?= esc($license['expires_at'] ?: 'Vitalícia') ?></td></tr>
      <?php endforeach ?>
      <?php if (! $recentLicenses): ?><tr><td colspan="4" class="empty-state"><strong>Ainda não há licenças</strong>Crie a primeira na página de licenças.</td></tr><?php endif ?>
      </tbody></table></div>
    </section>
    <div class="stack">
      <section class="panel" id="atualizacoes"><div class="panel-head"><div><div class="section-kicker">Manutenção</div><h2 class="panel-title">Atualizar servidor</h2><p class="panel-description">Instale uma Release mantendo banco e configurações.</p></div></div>
        <form method="post" enctype="multipart/form-data" action="<?= site_url('admin/update') ?>" id="updateForm"><?= $csrf ?><label class="file-drop" id="fileDrop" for="updatePackage"><span class="file-row"><span class="file-icon">ZIP</span><span class="file-copy"><strong id="fileName">Escolha o pacote da Release</strong><small id="fileHint">ZIP oficial do GitHub · até 100 MB</small></span><span class="file-choose">Procurar</span></span><input id="updatePackage" type="file" name="package" accept=".zip,application/zip" required></label><div class="update-actions"><span class="update-limit">Backup automático antes de aplicar.</span><button class="primary" id="updateButton" type="submit">↻&nbsp; Fazer backup e atualizar</button></div></form>
        <?php if ($updates): ?><div class="history"><?php foreach (array_slice($updates, 0, 3) as $update): ?><div class="history-row"><div><div class="history-version"><?= esc($update['version']) ?></div><div class="history-meta"><?= esc($update['applied_at']) ?></div></div><span class="history-count"><?= esc($update['files_updated']) ?> arquivos</span></div><?php endforeach ?></div><?php endif ?>
      </section>
      <section class="panel" id="integracao"><div class="panel-head"><div><div class="section-kicker">Desenvolvedores</div><h2 class="panel-title">Token da API</h2><p class="panel-description">Use em <code>Authorization: Bearer</code> nas chamadas administrativas.</p></div></div><div class="token-field"><input id="apiToken" type="password" value="<?= esc($apiToken) ?>" readonly aria-label="Token administrativo"><button class="quiet" type="button" id="toggleToken">Mostrar</button><button class="secondary" type="button" data-copy-token>Copiar</button></div><div class="token-warning"><span>!</span><span>Este token permite administrar licenças. Compartilhe apenas com integrações confiáveis.</span></div><div class="api-meta">Endpoint: <code>/api_admin.php</code></div></section>
    </div>
  </div>
</main>
</div>
<script>
(()=>{const input=document.getElementById('updatePackage'),drop=document.getElementById('fileDrop'),name=document.getElementById('fileName'),hint=document.getElementById('fileHint'),form=document.getElementById('updateForm'),submit=document.getElementById('updateButton');input.addEventListener('change',()=>{const file=input.files&&input.files[0];if(file){name.textContent=file.name;hint.textContent=(file.size/1024/1024).toFixed(1)+' MB · pronto para instalar';drop.classList.add('has-file')}else{name.textContent='Escolha o pacote da Release';hint.textContent='ZIP oficial do GitHub · até 100 MB';drop.classList.remove('has-file')}});form.addEventListener('submit',()=>{if(input.files&&input.files.length){submit.disabled=true;submit.textContent='Preparando atualização…'}});const token=document.getElementById('apiToken'),toggle=document.getElementById('toggleToken'),copy=document.querySelector('[data-copy-token]');toggle.addEventListener('click',()=>{const visible=token.type==='text';token.type=visible?'password':'text';toggle.textContent=visible?'Mostrar':'Ocultar'});copy.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(token.value);const old=copy.textContent;copy.textContent='Copiado';setTimeout(()=>copy.textContent=old,1300)}catch{token.focus();token.select()}})})();
</script>
</body>
</html>
