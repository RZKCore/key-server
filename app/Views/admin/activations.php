<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Ativações | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.activation-filter{display:flex;gap:10px;align-items:center;margin-bottom:14px}.activation-filter form{display:flex;gap:9px;align-items:center;flex:1}.activation-count{font-size:11px;color:#8b97a8;white-space:nowrap}.activation-table .data-table{min-width:850px}.activation-table .data-table td{padding-top:14px;padding-bottom:14px}.activation-site{font:11px ui-monospace,SFMono-Regular,Consolas,monospace;overflow-wrap:anywhere;color:#46546a}.activation-license{font-size:11px;font-weight:700;color:#36445a;text-decoration:none}.activation-license:hover{color:#4f5bd0}.activation-customer{display:block;font-size:10px;color:#8b97a8;margin-top:4px}.usage{font-size:11px;font-weight:700;color:#3d4a5e;white-space:nowrap}.activation-action{white-space:nowrap}.activation-action button{padding:6px 9px;font-size:10px}.page-nav{display:flex;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid #eef1f5;padding-top:14px;margin-top:8px}.page-nav-info{font-size:11px;color:#8b97a8}.page-nav-links{display:flex;align-items:center;gap:5px}.page-link{display:inline-flex;min-width:32px;height:32px;align-items:center;justify-content:center;padding:0 8px;border:1px solid var(--line);border-radius:7px;color:#58657a;text-decoration:none;font-size:11px;font-weight:650;background:#fff}.page-link:hover{background:#f4f5ff;color:#4f5bd0;border-color:#d8dcff}.page-link.current{background:var(--accent);color:white;border-color:var(--accent)}.page-link.disabled{color:#b8c0cb;background:#f8f9fb;pointer-events:none}@media(max-width:600px){.activation-filter,.activation-filter form{align-items:stretch;flex-direction:column}.activation-filter .search-wrap{width:100%}.page-nav{align-items:flex-start;flex-direction:column}.activation-count{align-self:flex-start}}
</style>
</head>
<body>
<?php $initials = strtoupper(mb_substr((string) $username, 0, 1)); ?>
<div class="shell">
<aside class="sidebar" aria-label="Navegação principal">
  <div class="brand"><div class="brand-mark">KS</div><div><div class="brand-name">Key Server</div><span class="brand-caption">Administração</span></div></div>
  <div class="nav-label">Workspace</div>
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span>Visão geral</a><a href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span>Licenças</a><a class="active" href="<?= site_url('admin/activations') ?>"><span class="nav-icon">◎</span>Ativações</a><a href="<?= site_url('admin/logs') ?>"><span class="nav-icon">≡</span>Registros</a><a href="<?= site_url('admin/blocked-targets') ?>"><span class="nav-icon">⊘</span>Bloqueios</a><a href="<?= site_url('admin/theme') ?>"><span class="nav-icon">◈</span>Versões Dooplay</a><a href="<?= site_url('admin/integrations') ?>"><span class="nav-icon">⌘</span>API e integrações</a><a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span>Atualizações</a><a href="<?= site_url('admin/settings') ?>"><span class="nav-icon">⚙</span>Configurações</a>
</nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Consulte os sites que usam cada licença e libere ativações.</div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none">Painel</a> <span aria-hidden="true">/</span> Ativações</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow">Uso das licenças</div><h1>Ativações e sites</h1><p>Pesquise domínios e veja quais licenças estão usando cada ativação.</p></div><div class="version-pill"><span class="version-dot"></span><?= esc($count) ?> ativações</div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>
  <section class="panel">
    <div class="panel-head"><div><div class="section-kicker">Ativações registradas</div><h2 class="panel-title">Sites vinculados</h2><p class="panel-description">A remoção libera imediatamente um espaço no limite da licença.</p></div></div>
    <div class="activation-filter"><form method="get" action="<?= site_url('admin/activations') ?>"><div class="search-wrap"><span class="search-icon">⌕</span><input class="search-input" type="search" name="q" value="<?= esc($query) ?>" placeholder="Buscar domínio, chave ou cliente…" aria-label="Buscar ativações"></div><button class="secondary" type="submit">Buscar</button><?php if ($query !== ''): ?><a class="secondary" href="<?= site_url('admin/activations') ?>">Limpar</a><?php endif ?></form><span class="activation-count"><?= esc($count) ?> encontrada(s)</span></div>
    <div class="table-scroll activation-table"><table class="data-table"><thead><tr><th>Site</th><th>Licença / Cliente</th><th>Ativado em</th><th>Uso do limite</th><th style="text-align:right">Ação</th></tr></thead><tbody>
      <?php foreach ($activations as $activation): ?><tr><td><span class="activation-site"><?= esc($activation['site_url']) ?></span></td><td><a class="activation-license" href="<?= site_url('admin/licenses/' . $activation['license_id']) ?>"><?= esc($activation['license_key']) ?></a><span class="activation-customer"><?= esc($activation['customer_name'] ?: 'Sem cliente') ?><?= $activation['customer_email'] ? ' · ' . esc($activation['customer_email']) : '' ?></span></td><td><?= esc(date('d/m/Y H:i', strtotime($activation['activated_at']))) ?></td><td><span class="usage"><?= esc($activation['site_count']) ?> de <?= (int) $activation['license_limit'] === 0 ? 'ilimitado' : esc($activation['license_limit']) ?></span></td><td><form class="activation-action" method="post" action="<?= site_url('admin/activations/' . $activation['activation_id'] . '/remove') ?>" onsubmit="return confirm('Remover a ativação deste site? Ele deixará de consumir um espaço na licença.')"><?= $csrf ?><?php if ($query !== ''): ?><input type="hidden" name="q" value="<?= esc($query) ?>"><?php endif ?><button class="danger-button" type="submit">Liberar site</button></form></td></tr><?php endforeach ?>
      <?php if (! $activations): ?><tr><td colspan="5" class="empty-state"><strong>Nenhuma ativação encontrada</strong><?= $query !== '' ? 'Tente outra chave, cliente ou domínio.' : 'Os sites aparecerão aqui quando uma licença for ativada.' ?></td></tr><?php endif ?>
    </tbody></table></div>
    <footer class="page-nav"><span class="page-nav-info">Mostrando <?= esc($start) ?>–<?= esc($end) ?> de <?= esc($count) ?></span><?php if ($totalPages > 1): ?><nav class="page-nav-links" aria-label="Paginação"><a class="page-link<?= $page <= 1 ? ' disabled' : '' ?>" href="<?= esc($previousUrl) ?>" aria-label="Página anterior">‹</a><?php foreach ($pageLinks as $link): ?><a class="page-link<?= $link['number'] === $page ? ' current' : '' ?>" href="<?= esc($link['url']) ?>"<?= $link['number'] === $page ? ' aria-current="page"' : '' ?>><?= esc($link['number']) ?></a><?php endforeach ?><a class="page-link<?= $page >= $totalPages ? ' disabled' : '' ?>" href="<?= esc($nextUrl) ?>" aria-label="Próxima página">›</a><a href="<?= site_url('admin/settings') ?>"><span class="nav-icon">⚙</span>Configurações</a>
</nav><?php endif ?></footer>
  </section>
</main>
</div>
</body>
</html>
