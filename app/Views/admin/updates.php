<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Atualizações | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.release-grid{display:grid;grid-template-columns:minmax(0,1.15fr) minmax(270px,.85fr);gap:17px;align-items:start}.release-status{display:flex;align-items:center;gap:11px;padding:15px;border-radius:10px;background:#f7f8fc;border:1px solid #e9edf3}.release-status.available{background:#effaf5;border-color:#c8edda}.release-status.current{background:#f5f7fa}.release-status-icon{width:36px;height:36px;border-radius:10px;display:grid;place-items:center;background:#e3f7ed;color:#11855b;font-size:17px;font-weight:800;flex:none}.release-status.current .release-status-icon{background:#e9edf3;color:#67758a}.release-status-title{font-weight:750;font-size:13px}.release-status-copy{font-size:11px;color:var(--muted);margin-top:2px}.release-meta{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin:16px 0}.release-meta-item{padding:11px;border:1px solid #edf0f4;border-radius:9px}.release-meta-label{font-size:10px;color:#8a96a8}.release-meta-value{font-size:12px;color:#39465a;font-weight:700;margin-top:3px;overflow-wrap:anywhere}.release-notes{background:#fafbfe;border:1px solid #edf0f4;border-radius:9px;padding:13px;color:#58657a;font-size:11px;white-space:pre-wrap;overflow-wrap:anywhere;max-height:260px;overflow:auto;margin-top:13px}.manual-update{margin-top:17px}.manual-update summary{cursor:pointer;color:#556278;font-size:11px;font-weight:700}.manual-update[open] summary{margin-bottom:13px}.check-form{display:inline}.release-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.history-list{margin-top:0}.release-warning{font-size:10px;color:#8c98aa;margin-top:12px}.release-loading{opacity:.65;pointer-events:none}@media(max-width:780px){.release-grid{grid-template-columns:1fr}}
</style>
</head>
<body>
<?php $initials = strtoupper(mb_substr((string) $username, 0, 1)); ?>
<div class="shell">
<aside class="sidebar" aria-label="Navegação principal">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption">Administração</span></div></div>
  <div class="nav-label">Workspace</div>
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span>Visão geral</a><a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span>Licenças</a><a class="active" href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span>Atualizações</a><a href="<?= site_url('admin') ?>#integracao"><span class="nav-icon">⌘</span>Integração API</a></nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Atualize o servidor preservando sua instalação.</div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none">Painel</a> <span aria-hidden="true">/</span> Atualizações</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow">Manutenção</div><h1>Atualizações</h1><p>Consulte e instale versões oficiais do Key Server sem reinstalar o sistema.</p></div><div class="version-pill"><span class="version-dot"></span>Instalada: <?= esc($version) ?></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <?php if ($githubError): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc($githubError) ?> O envio manual continua disponível abaixo.</span></div><?php endif ?>

  <div class="release-grid">
    <section class="panel">
      <div class="panel-head"><div><div class="section-kicker">GitHub Releases</div><h2 class="panel-title">Versão disponível</h2><p class="panel-description">A consulta busca apenas pacotes oficiais do repositório RZKCore/key-server.</p></div><form class="check-form" method="get" action="<?= site_url('admin/updates') ?>"><input type="hidden" name="refresh" value="1"><button class="quiet" type="submit">↻&nbsp; Verificar novamente</button></form></div>
      <?php if ($latestRelease): ?>
        <div class="release-status<?= $updateAvailable ? ' available' : ' current' ?>"><div class="release-status-icon"><?= $updateAvailable ? '↑' : '✓' ?></div><div><div class="release-status-title"><?= $updateAvailable ? 'Nova versão pronta para instalar' : 'Seu servidor está atualizado' ?></div><div class="release-status-copy"><?= $updateAvailable ? 'A versão ' . esc($latestRelease['version']) . ' está disponível no GitHub.' : 'Instalada e disponível: ' . esc($latestRelease['version']) ?></div></div></div>
        <div class="release-meta"><div class="release-meta-item"><div class="release-meta-label">Versão instalada</div><div class="release-meta-value"><?= esc($version) ?></div></div><div class="release-meta-item"><div class="release-meta-label">Última Release</div><div class="release-meta-value"><?= esc($latestRelease['version']) ?></div></div><div class="release-meta-item"><div class="release-meta-label">Publicado em</div><div class="release-meta-value"><?= esc($latestRelease['published_at'] !== '' ? date('d/m/Y H:i', strtotime($latestRelease['published_at'])) : 'Data indisponível') ?></div></div><div class="release-meta-item"><div class="release-meta-label">Pacote oficial</div><div class="release-meta-value"><?= esc(number_format($latestRelease['size'] / 1024 / 1024, 1, ',', '.')) ?> MB · download verificado</div></div></div>
        <?php if ($updateAvailable): ?><form method="post" action="<?= site_url('admin/updates/github') ?>" id="githubUpdateForm"><?= $csrf ?><input type="hidden" name="release_tag" value="<?= esc($latestRelease['tag']) ?>"><div class="release-actions"><button type="submit" class="primary" id="githubUpdateButton">⬇&nbsp; Baixar e instalar <?= esc($latestRelease['version']) ?></button><span class="update-limit">Backup e migrações são aplicados automaticamente.</span></div></form><?php endif ?>
        <?php if ($latestRelease['notes'] !== ''): ?><h3 class="panel-title" style="font-size:12px;margin:18px 0 0">Notas da versão</h3><div class="release-notes"><?= nl2br(esc($latestRelease['notes'])) ?></div><?php endif ?>
      <?php else: ?><div class="release-status current"><div class="release-status-icon">i</div><div><div class="release-status-title">Não foi possível consultar uma Release</div><div class="release-status-copy">Confira a conexão da hospedagem com o GitHub ou use o pacote manual.</div></div></div><?php endif ?>
      <div class="release-warning">A atualização mantém banco de dados, arquivo <code>.env</code>, `install.lock`, `writable/` e os pacotes do tema. Não feche a página durante a instalação.</div>
      <details class="manual-update"><summary>Enviar ZIP manualmente</summary><form method="post" enctype="multipart/form-data" action="<?= site_url('admin/updates/upload') ?>" id="manualUpdateForm"><?= $csrf ?><label class="file-drop" id="manualFileDrop" for="manualPackage"><span class="file-row"><span class="file-icon">ZIP</span><span class="file-copy"><strong id="manualFileName">Escolha o pacote oficial da Release</strong><small id="manualFileHint">Arquivo ZIP · até 100 MB</small></span><span class="file-choose">Procurar</span></span><input id="manualPackage" type="file" name="package" accept=".zip,application/zip" required></label><div class="update-actions"><span class="update-limit">O pacote precisa vir da seção Assets da Release.</span><button class="secondary" id="manualUpdateButton" type="submit">Fazer backup e instalar ZIP</button></div></form></details>
    </section>

    <section class="panel"><div class="panel-head"><div><div class="section-kicker">Auditoria</div><h2 class="panel-title">Histórico de atualizações</h2><p class="panel-description">Versões aplicadas nesta instalação.</p></div></div>
      <?php if ($updates): ?><div class="history history-list"><?php foreach ($updates as $update): ?><div class="history-row"><div><div class="history-version"><?= esc($update['version']) ?></div><div class="history-meta"><?= esc(date('d/m/Y H:i', strtotime($update['applied_at']))) ?></div></div><span class="history-count"><?= esc($update['files_updated']) ?> arquivos</span></div><?php endforeach ?></div><?php else: ?><div class="empty-state"><strong>Nenhuma atualização registrada</strong>As instalações feitas pelo painel aparecerão aqui.</div><?php endif ?>
    </section>
  </div>
</main>
</div>
<script>
(()=>{const setFile=(inputId,dropId,nameId,hintId)=>{const input=document.getElementById(inputId),drop=document.getElementById(dropId),name=document.getElementById(nameId),hint=document.getElementById(hintId);input.addEventListener('change',()=>{const file=input.files&&input.files[0];if(file){name.textContent=file.name;hint.textContent=(file.size/1024/1024).toFixed(1)+' MB · pronto para instalar';drop.classList.add('has-file')}else{drop.classList.remove('has-file')}})};setFile('manualPackage','manualFileDrop','manualFileName','manualFileHint');document.getElementById('githubUpdateForm')?.addEventListener('submit',event=>{if(!confirm('Instalar a versão oficial do GitHub? Será criado um backup antes de aplicar.')){event.preventDefault();return}const button=document.getElementById('githubUpdateButton');button.disabled=true;button.textContent='Baixando e instalando…'});document.getElementById('manualUpdateForm')?.addEventListener('submit',()=>{const button=document.getElementById('manualUpdateButton');button.disabled=true;button.textContent='Preparando atualização…'})})();
</script>
</body>
</html>
