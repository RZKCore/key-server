<!doctype html>
<html lang="<?= esc(session()->get('admin_locale') ?? 'pt-BR') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title><?= esc(lang('Admin.dashboard.title')) ?> | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
</head>
<body>
<?php
$initials = strtoupper(mb_substr((string) $username, 0, 1));
$statusLabels = ['valid' => lang('Admin.status.valid'), 'disabled' => lang('Admin.status.disabled'), 'inactive' => lang('Admin.status.inactive'), 'expired' => lang('Admin.status.expired')];
$actionLabels = lang('Admin.logs.actions');
$dateFormat = (session()->get('admin_locale') ?? 'pt-BR') === 'en' ? 'M j, Y H:i' : 'd/m/Y H:i';
?>
<div class="shell">
<aside class="sidebar" aria-label="<?= esc(lang('Admin.common.primaryNavigation')) ?>">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption"><?= lang('Admin.common.adminPanel') ?></span></div></div>
  <div class="nav-label"><?= lang('Admin.dashboard.workspace') ?></div>
  <nav class="nav">
    <a class="active" href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span><?= lang('Admin.navigation.overview') ?></a>
    <a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span><?= lang('Admin.navigation.licenses') ?></a>
    <a href="<?= site_url('admin/activations') ?>"><span class="nav-icon">◎</span><?= lang('Admin.navigation.activations') ?></a>
    <a href="<?= site_url('admin/logs') ?>"><span class="nav-icon">≡</span><?= lang('Admin.navigation.logs') ?></a>
    <a href="<?= site_url('admin/blocked-targets') ?>"><span class="nav-icon">⊘</span><?= lang('Admin.navigation.blocked') ?></a>
    <a href="<?= site_url('admin/theme') ?>"><span class="nav-icon">◈</span><?= lang('Admin.navigation.theme') ?></a>
    <a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span><?= lang('Admin.navigation.updates') ?></a>
    <a href="<?= site_url('admin/integrations') ?>"><span class="nav-icon">⌘</span><?= lang('Admin.navigation.integrations') ?></a>
  <a href="<?= site_url('admin/settings') ?>"><span class="nav-icon">⚙</span><?= lang('Admin.navigation.settings') ?></a>
</nav>
  <div class="sidebar-bottom"><strong>Key Server</strong><?= lang('Admin.dashboard.sidebar') ?></div>
</aside>
<main class="main" id="inicio">
  <header class="topbar"><div class="crumb"><?= lang('Admin.common.dashboard') ?> <span aria-hidden="true">/</span> <?= lang('Admin.dashboard.title') ?></div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit"><?= lang('Admin.common.logout') ?>&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow"><?= lang('Admin.dashboard.workspace') ?></div><h1><?= lang('Admin.dashboard.title') ?></h1><p><?= lang('Admin.dashboard.summary') ?></p></div><div class="version-pill"><span class="version-dot"></span>Key Server <?= esc($version) ?></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <section class="stats" aria-label="<?= esc(lang('Admin.dashboard.indicators')) ?>">
    <article class="stat"><div><div class="stat-label"><?= lang('Admin.dashboard.licenseTotal') ?></div><div class="stat-value"><?= esc($licenses) ?></div><div class="stat-note"><?= lang('Admin.dashboard.registeredKeys') ?></div></div><div class="stat-icon">▤</div></article>
    <article class="stat"><div><div class="stat-label"><?= lang('Admin.dashboard.validLicenses') ?></div><div class="stat-value"><?= esc($active) ?></div><div class="stat-note"><?= lang('Admin.dashboard.activeWithinTerm') ?></div></div><div class="stat-icon">✓</div></article>
    <article class="stat"><div><div class="stat-label"><?= lang('Admin.dashboard.activatedSites') ?></div><div class="stat-value"><?= esc($sites) ?></div><div class="stat-note"><?= lang('Admin.dashboard.registeredActivations') ?></div></div><div class="stat-icon">◎</div></article>
  </section>
  <div class="layout">
    <section class="panel">
      <div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.dashboard.recentChanges') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.recentLicenses') ?></h2><p class="panel-description"><?= lang('Admin.dashboard.latestEight') ?></p></div><a class="secondary" href="<?= site_url('admin/licenses') ?>"><?= lang('Admin.dashboard.viewAll') ?>&nbsp; →</a></div>
      <div class="table-scroll"><table class="data-table"><thead><tr><th><?= lang('Admin.dashboard.licenseCustomer') ?></th><th><?= lang('Admin.dashboard.state') ?></th><th><?= lang('Admin.dashboard.limit') ?></th><th><?= lang('Admin.dashboard.validity') ?></th></tr></thead><tbody>
      <?php foreach ($recentLicenses as $license): ?>
        <?php $status = (string) $license['status']; if ($status === 'valid' && ! empty($license['expires_at']) && strtotime($license['expires_at']) < time()) $status = 'expired'; $statusClass = in_array($status, ['valid','disabled','inactive','expired'], true) ? $status : 'other'; ?>
        <tr><td><a class="license-key" style="text-decoration:none" href="<?= site_url('admin/licenses/' . $license['id']) ?>"><?= esc($license['license_key']) ?></a><span class="subcell customer"><?= esc($license['customer_name'] ?: lang('Admin.dashboard.noCustomer')) ?></span></td><td><span class="status status-<?= esc($statusClass) ?>"><?= esc($statusLabels[$status] ?? ucfirst($status)) ?></span></td><td><?= esc($license['license_limit'] === '0' ? lang('Admin.dashboard.unlimited') : $license['license_limit']) ?></td><td><?= esc($license['expires_at'] ?: lang('Admin.dashboard.lifetime')) ?></td></tr>
      <?php endforeach ?>
      <?php if (! $recentLicenses): ?><tr><td colspan="4" class="empty-state"><strong><?= lang('Admin.dashboard.noLicenses') ?></strong><?= lang('Admin.dashboard.createFirst') ?></td></tr><?php endif ?>
      </tbody></table></div>
    </section>
    <div class="stack">
      <section class="panel" id="atualizacoes"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.dashboard.maintenance') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.updates') ?></h2><p class="panel-description"><?= lang('Admin.dashboard.updateDescription') ?></p></div></div>
        <div class="history-row"><div><div class="history-version"><?= lang('Admin.dashboard.installedVersion') ?></div><div class="history-meta">Key Server</div></div><span class="version-pill"><span class="version-dot"></span><?= esc($version) ?></span></div>
        <div class="update-actions"><span class="update-limit"><?= lang('Admin.dashboard.preservedData') ?></span><a class="primary" href="<?= site_url('admin/updates') ?>"><?= lang('Admin.dashboard.openUpdates') ?>&nbsp; →</a></div>
        <?php if ($updates): ?><div class="history"><?php foreach (array_slice($updates, 0, 3) as $update): ?><div class="history-row"><div><div class="history-version"><?= esc($update['version']) ?></div><div class="history-meta"><?= esc($update['applied_at']) ?></div></div><span class="history-count"><?= esc($update['files_updated']) ?> <?= lang('Admin.dashboard.files') ?></span></div><?php endforeach ?></div><?php endif ?>
      </section>
      <section class="panel" id="integracao"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.dashboard.developers') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.integrations') ?></h2><p class="panel-description"><?= lang('Admin.dashboard.integrationDescription') ?></p></div></div><div class="api-meta"><?= lang('Admin.dashboard.endpoint') ?>: <code>/api_admin.php</code></div><div class="update-actions"><span class="update-limit"><?= lang('Admin.dashboard.maskedToken') ?></span><a class="primary" href="<?= site_url('admin/integrations') ?>"><?= lang('Admin.dashboard.openIntegrations') ?>&nbsp; →</a></div></section>
      <section class="panel"><div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.dashboard.recentChanges') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.activityTitle') ?></h2><p class="panel-description"><?= lang('Admin.dashboard.activityDescription') ?></p></div><a class="secondary" href="<?= site_url('admin/logs') ?>"><?= lang('Admin.dashboard.openActivity') ?>&nbsp; →</a></div>
        <?php if ($recentActivity): ?><div class="table-scroll"><table class="data-table"><thead><tr><th><?= lang('Admin.dashboard.activityDate') ?></th><th><?= lang('Admin.dashboard.activityAction') ?></th><th><?= lang('Admin.dashboard.activityKey') ?></th><th><?= lang('Admin.dashboard.activityDomain') ?></th><th><?= lang('Admin.dashboard.activityResult') ?></th></tr></thead><tbody>
          <?php foreach ($recentActivity as $event): ?><tr><td><?= esc(date($dateFormat, strtotime($event['created_at']))) ?></td><td><?= esc($actionLabels[$event['action']] ?? $event['action']) ?></td><td><code><?= esc($event['license_key']) ?></code></td><td><?= esc($event['site_url'] ?: '—') ?></td><td><?= esc($event['status']) ?></td></tr><?php endforeach ?>
        </tbody></table></div><?php else: ?><div class="empty-state"><strong><?= lang('Admin.dashboard.noActivity') ?></strong><?= lang('Admin.dashboard.noActivityDescription') ?></div><?php endif ?>
      </section>
    </div>
  </div>
</main>
</div>
</body>
</html>
