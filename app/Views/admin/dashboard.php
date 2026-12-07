<!doctype html>
<html lang="<?= esc(session()->get('admin_locale') ?? 'pt-BR') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title><?= esc(lang('Admin.dashboard.title')) ?> | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<link rel="stylesheet" href="<?= base_url('assets/dashboard.css?v=' . rawurlencode($version)) ?>">
</head>
<body>
<?php
$initials = strtoupper(mb_substr((string) $username, 0, 1));
$statusLabels = ['valid' => lang('Admin.status.valid'), 'disabled' => lang('Admin.status.disabled'), 'inactive' => lang('Admin.status.inactive'), 'expired' => lang('Admin.status.expired')];
$actionLabels = lang('Admin.logs.actions');
$isEnglish = (session()->get('admin_locale') ?? 'pt-BR') === 'en';
$dateFormat = $isEnglish ? 'M j, Y' : 'd/m/Y';
$dateTimeFormat = $isEnglish ? 'M j, Y H:i' : 'd/m/Y H:i';
$formatNumber = static fn (int $number): string => number_format($number, 0, $isEnglish ? '.' : ',', $isEnglish ? ',' : '.');
?>
<div class="shell">
<aside class="sidebar" aria-label="<?= esc(lang('Admin.common.primaryNavigation')) ?>">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption"><?= lang('Admin.common.adminPanel') ?></span></div></div>
  <div class="nav-label"><?= lang('Admin.dashboard.workspace') ?></div>
  <?= view('admin/_navigation', ['active' => 'overview']) ?>
  <div class="sidebar-bottom"><strong>Key Server</strong><?= lang('Admin.dashboard.sidebar') ?></div>
</aside>
<main class="main dashboard-main" id="inicio">
  <header class="topbar"><div class="crumb"><?= lang('Admin.common.dashboard') ?> <span aria-hidden="true">/</span> <?= lang('Admin.dashboard.title') ?></div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit"><?= lang('Admin.common.logout') ?>&nbsp; ↗</button></form></div></header>
  <section class="dashboard-heading"><div><div class="eyebrow"><?= lang('Admin.dashboard.workspace') ?></div><h1><?= lang('Admin.dashboard.title') ?></h1><p><?= lang('Admin.dashboard.summary') ?></p></div><div class="dashboard-heading-meta"><time class="dashboard-date" datetime="<?= esc(date(DATE_ATOM)) ?>"><span class="dashboard-date-icon" aria-hidden="true">▦</span><?= esc(date($dateFormat)) ?></time><span class="dashboard-version"><span class="version-dot"></span>Key Server <?= esc($version) ?></span></div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>

  <section class="dashboard-metrics" aria-label="<?= esc(lang('Admin.dashboard.indicators')) ?>">
    <article class="dashboard-metric"><div class="dashboard-metric-top"><span class="dashboard-metric-label"><?= lang('Admin.dashboard.licenseTotal') ?></span><span class="dashboard-metric-icon metric-indigo" aria-hidden="true">▤</span></div><div class="dashboard-metric-value"><?= esc($formatNumber((int) $licenses)) ?></div><div class="dashboard-metric-foot"><?= lang('Admin.dashboard.registeredKeys') ?></div></article>
    <article class="dashboard-metric"><div class="dashboard-metric-top"><span class="dashboard-metric-label"><?= lang('Admin.dashboard.validLicenses') ?></span><span class="dashboard-metric-icon metric-green" aria-hidden="true">✓</span></div><div class="dashboard-metric-value"><?= esc($formatNumber((int) $active)) ?></div><div class="dashboard-metric-foot"><?= lang('Admin.dashboard.activeWithinTerm') ?></div></article>
    <article class="dashboard-metric"><div class="dashboard-metric-top"><span class="dashboard-metric-label"><?= lang('Admin.dashboard.activatedSites') ?></span><span class="dashboard-metric-icon metric-blue" aria-hidden="true">◎</span></div><div class="dashboard-metric-value"><?= esc($formatNumber((int) $sites)) ?></div><div class="dashboard-metric-foot"><?= lang('Admin.dashboard.registeredActivations') ?></div></article>
    <article class="dashboard-metric<?= (int) $expiring > 0 ? ' dashboard-metric-warning' : '' ?>"><div class="dashboard-metric-top"><span class="dashboard-metric-label"><?= lang('Admin.dashboard.expiringSoon') ?></span><span class="dashboard-metric-icon metric-amber" aria-hidden="true">◷</span></div><div class="dashboard-metric-value"><?= esc($formatNumber((int) $expiring)) ?></div><div class="dashboard-metric-foot"><?= lang('Admin.dashboard.expiryWindow') ?></div></article>
  </section>

  <div class="dashboard-alert<?= (int) $expiring > 0 ? ' dashboard-alert-warning' : ' dashboard-alert-clear' ?>" role="status">
    <span class="dashboard-alert-icon" aria-hidden="true"><?= (int) $expiring > 0 ? '!' : '✓' ?></span>
    <span class="dashboard-alert-copy"><?= (int) $expiring > 0 ? lang('Admin.dashboard.renewalAlert', [$formatNumber((int) $expiring)]) : lang('Admin.dashboard.noRenewalAlert') ?></span>
    <?php if ((int) $expiring > 0): ?><a href="<?= site_url('admin/licenses?validity=expiring') ?>"><?= lang('Admin.dashboard.reviewExpiring') ?> <span aria-hidden="true">→</span></a><?php endif ?>
  </div>

  <div class="dashboard-grid">
    <div class="dashboard-primary-column">
      <section class="panel dashboard-panel">
        <div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.dashboard.recentChanges') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.recentLicenses') ?></h2><p class="panel-description"><?= lang('Admin.dashboard.latestEight') ?></p></div><a class="secondary" href="<?= site_url('admin/licenses') ?>"><?= lang('Admin.dashboard.viewAll') ?>&nbsp; →</a></div>
        <div class="table-scroll dashboard-table-wrap"><table class="data-table dashboard-license-table"><thead><tr><th><?= lang('Admin.dashboard.licenseCustomer') ?></th><th><?= lang('Admin.dashboard.state') ?></th><th><?= lang('Admin.dashboard.limit') ?></th><th><?= lang('Admin.dashboard.validity') ?></th></tr></thead><tbody>
          <?php foreach ($recentLicenses as $license): ?>
            <?php $status = (string) $license['status']; if ($status === 'valid' && ! empty($license['expires_at']) && strtotime($license['expires_at']) < time()) $status = 'expired'; $statusClass = in_array($status, ['valid','disabled','inactive','expired'], true) ? $status : 'other'; $expiryLabel = ! empty($license['expires_at']) ? date($dateFormat, strtotime($license['expires_at'])) : lang('Admin.dashboard.lifetime'); ?>
            <tr><td><a class="license-key" href="<?= site_url('admin/licenses/' . $license['id']) ?>"><?= esc($license['license_key']) ?></a><span class="subcell customer"><?= esc($license['customer_name'] ?: lang('Admin.dashboard.noCustomer')) ?></span></td><td><span class="status status-<?= esc($statusClass) ?>"><?= esc($statusLabels[$status] ?? ucfirst($status)) ?></span></td><td><?= esc((int) $license['license_limit'] === 0 ? lang('Admin.dashboard.unlimited') : $formatNumber((int) $license['license_limit'])) ?></td><td><?= esc($expiryLabel) ?></td></tr>
          <?php endforeach ?>
          <?php if (! $recentLicenses): ?><tr><td colspan="4" class="empty-state"><strong><?= lang('Admin.dashboard.noLicenses') ?></strong><?= lang('Admin.dashboard.createFirst') ?></td></tr><?php endif ?>
        </tbody></table></div>
      </section>

      <section class="panel dashboard-panel">
        <div class="panel-head"><div><div class="section-kicker"><?= lang('Admin.dashboard.recentChanges') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.activityTitle') ?></h2><p class="panel-description"><?= lang('Admin.dashboard.activityDescription') ?></p></div><a class="secondary" href="<?= site_url('admin/logs') ?>"><?= lang('Admin.dashboard.openActivity') ?>&nbsp; →</a></div>
        <?php if ($recentActivity): ?><div class="table-scroll dashboard-table-wrap"><table class="data-table dashboard-activity-table"><thead><tr><th><?= lang('Admin.dashboard.activityDate') ?></th><th><?= lang('Admin.dashboard.activityAction') ?></th><th><?= lang('Admin.dashboard.activityKey') ?></th><th><?= lang('Admin.dashboard.activityDomain') ?></th><th><?= lang('Admin.dashboard.activityResult') ?></th></tr></thead><tbody>
          <?php foreach ($recentActivity as $event): ?><tr><td class="dashboard-nowrap"><?= esc(date($dateTimeFormat, strtotime($event['created_at']))) ?></td><td><?= esc($actionLabels[$event['action']] ?? $event['action']) ?></td><td><code class="dashboard-key"><?= esc($event['license_key']) ?></code></td><td><span class="dashboard-domain"><?= esc($event['site_url'] ?: '—') ?></span></td><td><span class="dashboard-result"><?= esc($event['status']) ?></span></td></tr><?php endforeach ?>
        </tbody></table></div><?php else: ?><div class="dashboard-empty"><span class="dashboard-empty-icon" aria-hidden="true">≡</span><div><strong><?= lang('Admin.dashboard.noActivity') ?></strong><p><?= lang('Admin.dashboard.noActivityDescription') ?></p></div></div><?php endif ?>
      </section>
    </div>

    <aside class="dashboard-secondary-column" aria-label="<?= esc(lang('Admin.dashboard.quickAccess')) ?>">
      <section class="panel dashboard-panel dashboard-update-card">
        <div class="dashboard-card-heading"><span class="dashboard-card-icon metric-indigo" aria-hidden="true">↻</span><div><div class="section-kicker"><?= lang('Admin.dashboard.maintenance') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.updates') ?></h2></div></div>
        <p class="panel-description"><?= lang('Admin.dashboard.updateDescription') ?></p>
        <div class="dashboard-installed-version"><div><span class="dashboard-metric-label"><?= lang('Admin.dashboard.installedVersion') ?></span><strong><?= esc($version) ?></strong></div><span class="dashboard-installed-state"><i></i><?= lang('Admin.dashboard.installed') ?></span></div>
        <div class="dashboard-preservation"><span aria-hidden="true">✓</span><?= lang('Admin.dashboard.preservedData') ?></div>
        <a class="primary dashboard-full-button" href="<?= site_url('admin/updates') ?>"><?= lang('Admin.dashboard.openUpdates') ?>&nbsp; →</a>
        <?php if ($updates): ?><div class="dashboard-update-history"><?php foreach (array_slice($updates, 0, 3) as $update): ?><div class="dashboard-update-row"><div><strong><?= esc($update['version']) ?></strong><span><?= esc(date($dateTimeFormat, strtotime($update['applied_at']))) ?></span></div><small><?= esc($formatNumber((int) $update['files_updated'])) ?> <?= lang('Admin.dashboard.files') ?></small></div><?php endforeach ?></div><?php endif ?>
      </section>

      <section class="panel dashboard-panel dashboard-integration-card">
        <div class="dashboard-card-heading"><span class="dashboard-card-icon metric-blue" aria-hidden="true">⌘</span><div><div class="section-kicker"><?= lang('Admin.dashboard.developers') ?></div><h2 class="panel-title"><?= lang('Admin.dashboard.integrations') ?></h2></div></div>
        <p class="panel-description"><?= lang('Admin.dashboard.integrationDescription') ?></p>
        <div class="dashboard-endpoint"><span><?= lang('Admin.dashboard.endpoint') ?></span><code>/api_admin.php</code></div>
        <div class="dashboard-token-note"><span class="dashboard-token-dot"></span><?= lang('Admin.dashboard.maskedToken') ?></div>
        <a class="secondary dashboard-full-button" href="<?= site_url('admin/integrations') ?>"><?= lang('Admin.dashboard.openIntegrations') ?>&nbsp; →</a>
      </section>
    </aside>
  </div>
</main>
</div>
</body>
</html>
