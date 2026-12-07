<!doctype html>
<html lang="<?= esc(session()->get('admin_locale') ?? 'pt-BR') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title><?= esc(lang('Admin.theme.title')) ?> | Key Server</title>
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
<aside class="sidebar" aria-label="<?= esc(lang('Admin.common.primaryNavigation')) ?>">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption"><?= lang('Admin.common.adminPanel') ?></span></div></div>
  <div class="nav-label"><?= lang('Admin.dashboard.workspace') ?></div>
  <?= view('admin/_navigation', ['active' => 'theme']) ?>
  <div class="sidebar-bottom"><strong>Key Server</strong><?= lang('Admin.theme.sidebar') ?></div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none"><?= lang('Admin.theme.dashboard') ?></a> <span aria-hidden="true">/</span> <?= lang('Admin.navigation.theme') ?></div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit"><?= lang('Admin.common.logout') ?>&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow"><?= lang('Admin.theme.eyebrow') ?></div><h1><?= lang('Admin.theme.title') ?></h1><p><?= lang('Admin.theme.description') ?> <code>get_version</code>.</p></div><div class="version-pill"><span class="version-dot"></span><?= esc($settings['theme_version'] ?? '1.0.0') ?></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <div class="theme-layout">
    <section class="panel"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.theme.publication') ?></div><h2 class="panel-title"><?= lang('Admin.theme.versionConfig') ?></h2><p class="panel-description"><?= lang('Admin.theme.saveHint') ?></p></div></div>
      <form class="theme-form" method="post" action="<?= site_url('admin/theme') ?>" enctype="multipart/form-data"><?= $csrf ?>
        <div class="theme-fields"><div class="field"><label for="theme_version"><?= lang('Admin.theme.version') ?></label><input id="theme_version" name="theme_version" maxlength="32" value="<?= esc($settings['theme_version'] ?? '1.0.0') ?>" placeholder="2.5.5" required><div class="hint"><?= lang('Admin.theme.versionExample') ?></div></div><div class="field"><label for="theme_url"><?= lang('Admin.theme.infoPage') ?></label><input id="theme_url" name="theme_url" type="url" maxlength="2048" value="<?= esc($settings['theme_url'] ?? '') ?>" placeholder="https://exemplo.com/atualizacao"></div><div class="field full"><label for="changelog"><?= lang('Admin.theme.changelog') ?></label><textarea id="changelog" name="changelog" maxlength="20000" placeholder="<?= esc(lang('Admin.theme.changelogPlaceholder')) ?>"><?= esc($settings['changelog'] ?? '') ?></textarea><div class="hint"><?= lang('Admin.theme.changelogHint') ?></div></div></div>
        <div class="field"><label for="package"><?= lang('Admin.theme.zipPackage') ?> <span style="font-weight:400;color:#919cad">(<?= lang('Admin.theme.optional100mb') ?>)</span></label><input id="package" name="package" type="file" accept=".zip,application/zip"><div class="hint"><?= lang('Admin.theme.zipHint') ?></div></div>
        <div><div class="section-kicker"><?= lang('Admin.theme.packageSource') ?></div><div class="package-mode"><label class="package-choice"><input type="radio" name="package_mode" value="internal"<?= $selectedMode === 'internal' ? ' checked' : '' ?>><span><strong><?= lang('Admin.theme.internal') ?></strong><small><?= lang('Admin.theme.internalHint') ?></small></span></label><label class="package-choice"><input type="radio" name="package_mode" value="external"<?= $selectedMode === 'external' ? ' checked' : '' ?>><span><strong><?= lang('Admin.theme.external') ?></strong><small><?= lang('Admin.theme.externalHint') ?></small></span></label><label class="package-choice"><input type="radio" name="package_mode" value="none"<?= $selectedMode === 'none' ? ' checked' : '' ?>><span><strong><?= lang('Admin.theme.none') ?></strong><small><?= lang('Admin.theme.noneHint') ?></small></span></label></div></div>
        <div class="field"><label for="package_url"><?= lang('Admin.theme.externalUrl') ?></label><input id="package_url" name="package_url" type="url" maxlength="2048" value="<?= esc($packageUrl) ?>" placeholder="https://cdn.exemplo.com/dooplay.zip"><div class="hint"><?= lang('Admin.theme.externalHintShort') ?></div></div>
        <div class="form-footer"><span class="hint"><?= lang('Admin.theme.licenseCheck') ?></span><button class="primary" type="submit"><?= lang('Admin.theme.saveVersion') ?></button></div>
      </form>
    </section>
    <div class="theme-stack">
      <section class="panel"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.theme.servedByApi') ?></div><h2 class="panel-title"><?= lang('Admin.theme.activePackage') ?></h2><p class="panel-description"><?= lang('Admin.theme.packageSummary') ?></p></div></div><div class="package-meta"><div class="history-row"><div><div class="history-version"><?= lang('Admin.theme.activeVersion') ?></div><div class="history-meta">Dooplay</div></div><span class="version-preview"><?= esc($settings['theme_version'] ?? '1.0.0') ?></span></div><?php if ($packageFile !== ''): ?><div class="history-row"><div><div class="history-version"><?= lang('Admin.theme.file') ?></div><div class="history-meta"><?= $packageExists ? esc(number_format($packageSize / 1048576, 2)) . ' MB' : lang('Admin.theme.fileMissing') ?></div></div><span class="package-file"><?= esc($packageFile) ?></span></div><?php if ($packageSha256 !== ''): ?><div><div class="history-version">SHA-256</div><div class="package-hash"><?= esc($packageSha256) ?></div></div><?php endif ?><?php elseif ($packageUrl !== ''): ?><div class="history-row"><div><div class="history-version"><?= lang('Admin.theme.externalUrl') ?></div><div class="history-meta"><?= lang('Admin.theme.externalDelivery') ?></div></div><span class="package-file"><?= esc($packageUrl) ?></span></div><?php else: ?><div class="empty-state"><strong><?= lang('Admin.theme.noPackage') ?></strong><?= lang('Admin.theme.noPackageHint') ?></div><?php endif ?><div class="history-row"><div><div class="history-version"><?= lang('Admin.theme.versionEndpoint') ?></div><div class="history-meta"><?= lang('Admin.theme.themeDooplay') ?></div></div><code>/?edd_action=get_version</code></div><div class="history-row"><div><div class="history-version"><?= lang('Admin.theme.protectedDownload') ?></div><div class="history-meta"><?= lang('Admin.theme.internalZipOnly') ?></div></div><code>/?edd_action=download_package</code></div></div></section>
      <div class="theme-warning"><strong><?= lang('Admin.theme.preservation') ?></strong> <?= lang('Admin.theme.preservationHint') ?> <code>releases/</code>. <?= lang('Admin.theme.backupHint') ?></div>
    </div>
  </div>
</main>
</div>
</body>
</html>
