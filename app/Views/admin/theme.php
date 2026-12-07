<!doctype html>
<html lang="<?= esc(session()->get('admin_locale') ?? 'pt-BR') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Versões do Dooplay | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.theme-layout{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(280px,.75fr);gap:17px;align-items:start}.theme-stack{display:grid;gap:17px}.theme-form{display:grid;gap:15px}.theme-fields{display:grid;grid-template-columns:1fr 1fr;gap:13px}.theme-fields .full{grid-column:1/-1}.theme-form textarea{min-height:150px;resize:vertical}.package-mode{display:grid;gap:9px;margin-top:12px}.package-choice{display:flex;align-items:flex-start;gap:9px;padding:11px;border:1px solid #e8ebf0;border-radius:9px;cursor:pointer}.package-choice:has(input:checked){border-color:#c6ccff;background:#f7f7ff}.package-choice input{margin:3px 0 0}.package-choice strong{display:block;color:#3f4b5f;font-size:11px}.package-choice small{display:block;color:#8b97a8;font-size:10px;line-height:1.5;margin-top:3px}.package-meta{display:grid;gap:9px}.package-meta .history-row{margin:0}.package-hash{font:10px ui-monospace,SFMono-Regular,Consolas,monospace;color:#6c788a;word-break:break-all}.theme-warning{padding:11px 13px;border:1px solid #f4dfb9;border-radius:9px;background:#fffaf0;color:#8a6426;font-size:10px;line-height:1.6}.theme-warning strong{color:#74511b}.version-preview{font-size:18px;font-weight:750;color:#37455b}.package-file{font:11px ui-monospace,SFMono-Regular,Consolas,monospace;overflow-wrap:anywhere;color:#46546a}@media(max-width:850px){.theme-layout{grid-template-columns:1fr}}@media(max-width:560px){.theme-fields{grid-template-columns:1fr}.theme-fields .full{grid-column:auto}}
</style>
</head>
<body>
<?php
$initials = strtoupper(mb_substr((string) $username, 0, 1));
$packageFile = (string) ($settings['package_file'] ?? '');
$packageUrl = (string) ($settings['package_url'] ?? '');
$selectedMode = $packageFile !== '' ? 'internal' : ($packageUrl !== '' ? 'external' : 'none');
?>
<div class="shell">
<aside class="sidebar" aria-label="Navegação principal">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption">Administração</span></div></div>
  <div class="nav-label">Workspace</div>
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span><?= lang('Admin.navigation.overview') ?></a><a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span><?= lang('Admin.navigation.licenses') ?></a><a href="<?= site_url('admin/activations') ?>"><span class="nav-icon">◎</span><?= lang('Admin.navigation.activations') ?></a><a href="<?= site_url('admin/logs') ?>"><span class="nav-icon">≡</span><?= lang('Admin.navigation.logs') ?></a><a href="<?= site_url('admin/blocked-targets') ?>"><span class="nav-icon">⊘</span><?= lang('Admin.navigation.blocked') ?></a><a class="active" href="<?= site_url('admin/theme') ?>"><span class="nav-icon">◈</span><?= lang('Admin.navigation.theme') ?></a><a href="<?= site_url('admin/integrations') ?>"><span class="nav-icon">⌘</span><?= lang('Admin.navigation.integrations') ?></a><a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span><?= lang('Admin.navigation.updates') ?></a><a href="<?= site_url('admin/settings') ?>"><span class="nav-icon">⚙</span><?= lang('Admin.navigation.settings') ?></a>
</nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Publique versões e pacotes do tema Dooplay.</div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none">Painel</a> <span aria-hidden="true">/</span> Versões Dooplay</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow">Distribuição do tema</div><h1>Versões e pacotes Dooplay</h1><p>Configure as informações entregues pelo endpoint <code>get_version</code>.</p></div><div class="version-pill"><span class="version-dot"></span><?= esc($settings['theme_version'] ?? '1.0.0') ?></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <div class="theme-layout">
    <section class="panel"><div class="panel-head"><div><div class="section-kicker">Publicação</div><h2 class="panel-title">Configuração da versão</h2><p class="panel-description">Ao salvar, o tema recebe os dados atualizados em sua próxima consulta à API.</p></div></div>
      <form class="theme-form" method="post" action="<?= site_url('admin/theme') ?>" enctype="multipart/form-data"><?= $csrf ?>
        <div class="theme-fields"><div class="field"><label for="theme_version">Versão do tema</label><input id="theme_version" name="theme_version" maxlength="32" value="<?= esc($settings['theme_version'] ?? '1.0.0') ?>" placeholder="2.5.5" required><div class="hint">Exemplo: 2.5.6 ou 2.6.0-beta.1</div></div><div class="field"><label for="theme_url">Página de informações</label><input id="theme_url" name="theme_url" type="url" maxlength="2048" value="<?= esc($settings['theme_url'] ?? '') ?>" placeholder="https://exemplo.com/atualizacao"></div><div class="field full"><label for="changelog">Changelog</label><textarea id="changelog" name="changelog" maxlength="20000" placeholder="Descreva as mudanças desta versão…"><?= esc($settings['changelog'] ?? '') ?></textarea><div class="hint">Até 20.000 caracteres; o tema exibe este texto na atualização.</div></div></div>
        <div class="field"><label for="package">Pacote ZIP do Dooplay <span style="font-weight:400;color:#919cad">(opcional, até 100 MB)</span></label><input id="package" name="package" type="file" accept=".zip,application/zip"><div class="hint">O pacote é verificado como ZIP, recebe um nome seguro e é guardado em releases/.</div></div>
        <div><div class="section-kicker">Origem do pacote</div><div class="package-mode"><label class="package-choice"><input type="radio" name="package_mode" value="internal"<?= $selectedMode === 'internal' ? ' checked' : '' ?>><span><strong>ZIP armazenado no servidor</strong><small>Entrega protegida pelo servidor de licenças; selecione também um arquivo para substituir o atual.</small></span></label><label class="package-choice"><input type="radio" name="package_mode" value="external"<?= $selectedMode === 'external' ? ' checked' : '' ?>><span><strong>Endereço externo</strong><small>O servidor valida a licença e então redireciona para o endereço HTTP/HTTPS abaixo.</small></span></label><label class="package-choice"><input type="radio" name="package_mode" value="none"<?= $selectedMode === 'none' ? ' checked' : '' ?>><span><strong>Sem pacote publicado</strong><small>Retira a oferta do pacote, mas preserva os arquivos antigos em releases/.</small></span></label></div></div>
        <div class="field"><label for="package_url">Endereço externo do pacote</label><input id="package_url" name="package_url" type="url" maxlength="2048" value="<?= esc($packageUrl) ?>" placeholder="https://cdn.exemplo.com/dooplay.zip"><div class="hint">Usado quando a origem “Endereço externo” estiver selecionada.</div></div>
        <div class="form-footer"><span class="hint">A API só libera o ZIP interno depois de validar a licença.</span><button class="primary" type="submit">Salvar versão</button></div>
      </form>
    </section>
    <div class="theme-stack">
      <section class="panel"><div class="panel-head"><div><div class="section-kicker">Servido pela API</div><h2 class="panel-title">Pacote ativo</h2><p class="panel-description">Resumo dos dados atualmente usados por get_version e download_package.</p></div></div><div class="package-meta"><div class="history-row"><div><div class="history-version">Versão ativa</div><div class="history-meta">Dooplay</div></div><span class="version-preview"><?= esc($settings['theme_version'] ?? '1.0.0') ?></span></div><?php if ($packageFile !== ''): ?><div class="history-row"><div><div class="history-version">Arquivo</div><div class="history-meta"><?= $packageExists ? esc(number_format($packageSize / 1048576, 2)) . ' MB' : 'Arquivo não encontrado no servidor' ?></div></div><span class="package-file"><?= esc($packageFile) ?></span></div><?php if ($packageSha256 !== ''): ?><div><div class="history-version">SHA-256</div><div class="package-hash"><?= esc($packageSha256) ?></div></div><?php endif ?><?php elseif ($packageUrl !== ''): ?><div class="history-row"><div><div class="history-version">Endereço do pacote</div><div class="history-meta">Entrega externa</div></div><span class="package-file"><?= esc($packageUrl) ?></span></div><?php else: ?><div class="empty-state"><strong>Nenhum pacote ativo</strong>O endpoint informa versão e changelog, mas não oferece um arquivo para baixar.</div><?php endif ?><div class="history-row"><div><div class="history-version">Endpoint de versão</div><div class="history-meta">Tema Dooplay</div></div><code>/?edd_action=get_version</code></div><div class="history-row"><div><div class="history-version">Download protegido</div><div class="history-meta">Apenas para ZIP interno</div></div><code>/?edd_action=download_package</code></div></div></section>
      <div class="theme-warning"><strong>Preservação dos arquivos:</strong> substituir ou retirar a publicação não apaga ZIPs antigos de <code>releases/</code>. Faça backup antes de remover arquivos manualmente.</div>
    </div>
  </div>
</main>
</div>
</body>
</html>
