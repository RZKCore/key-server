<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Licenças | Key Server</title>
<link rel="stylesheet" href="<?= base_url('assets/admin.css?v=' . rawurlencode($version)) ?>">
<style>
.license-create{margin-bottom:18px}.license-create summary{cursor:pointer;list-style:none;display:flex;align-items:center;justify-content:space-between;gap:12px}.license-create summary::-webkit-details-marker{display:none}.license-create[open] summary{margin-bottom:19px}.license-create summary .summary-title{font-size:15px;font-weight:740;color:var(--ink)}.license-create summary .summary-copy{display:block;color:var(--muted);font-size:11px;font-weight:400;margin-top:3px}.create-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px 14px}.create-grid .field{min-width:0}.create-grid .field.full{grid-column:1/-1}.license-filter{display:flex;gap:9px;align-items:center;margin-bottom:12px}.license-filter form{display:flex;gap:9px;align-items:center;flex:1}.license-count{font-size:11px;color:#8b97a8;white-space:nowrap}.page-nav{display:flex;justify-content:space-between;align-items:center;gap:12px;border-top:1px solid #eef1f5;padding-top:14px;margin-top:8px}.page-nav-info{font-size:11px;color:#8b97a8}.page-nav-links{display:flex;align-items:center;gap:5px}.page-link{display:inline-flex;min-width:32px;height:32px;align-items:center;justify-content:center;padding:0 8px;border:1px solid var(--line);border-radius:7px;color:#58657a;text-decoration:none;font-size:11px;font-weight:650;background:#fff}.page-link:hover{background:#f4f5ff;color:#4f5bd0;border-color:#d8dcff}.page-link.current{background:var(--accent);color:white;border-color:var(--accent)}.page-link.disabled{color:#b8c0cb;background:#f8f9fb;pointer-events:none}.license-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px}.license-table .data-table{min-width:740px}.license-table .data-table td{padding-top:14px;padding-bottom:14px}.filter-button{white-space:nowrap}.license-filter .search-wrap{flex:1}.license-filter .select-small{min-width:150px}@media(max-width:600px){.license-filter,.license-filter form{align-items:stretch;flex-direction:column}.license-filter .select-small{width:100%}.page-nav{align-items:flex-start;flex-direction:column}.create-grid{grid-template-columns:1fr}.create-grid .field.full{grid-column:auto}.license-count{align-self:flex-start}}
</style>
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
  <nav class="nav"><a href="<?= site_url('admin') ?>"><span class="nav-icon">◫</span>Visão geral</a><a class="active" href="<?= site_url('admin/licenses') ?>"><span class="nav-icon">▤</span>Licenças</a><a href="<?= site_url('admin/updates') ?>"><span class="nav-icon">↻</span>Atualizações</a><a href="<?= site_url('admin') ?>#integracao"><span class="nav-icon">⌘</span>Integração API</a></nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Gerencie licenças e versões do seu servidor.</div>
</aside>
<main class="main">
  <header class="topbar"><div class="crumb"><a href="<?= site_url('admin') ?>" style="color:inherit;text-decoration:none">Painel</a> <span aria-hidden="true">/</span> Licenças</div><div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div></header>
  <section class="page-heading"><div><div class="eyebrow">Acessos</div><h1>Licenças</h1><p>Crie, localize e administre as licenças dos seus clientes.</p></div><div class="version-pill"><span class="version-dot"></span><?= esc($count) ?> registros</div></section>
  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>

  <details class="panel license-create" id="criar">
    <summary><span><span class="summary-title">Criar licença</span><span class="summary-copy">Gere uma nova chave de acesso para um cliente.</span></span><span class="primary">＋&nbsp; Nova licença</span></summary>
    <form method="post" action="<?= site_url('admin/licenses') ?>"><?= $csrf ?>
      <div class="create-grid">
        <div class="field full"><label for="license_key">Chave da licença</label><input id="license_key" name="license_key" maxlength="128" placeholder="Deixe vazio para gerar automaticamente"><div class="hint">A chave deve ser única; se ficar vazia, o sistema gera uma chave segura.</div></div>
        <div class="field"><label for="license_limit">Limite de sites</label><input id="license_limit" name="license_limit" type="number" min="0" value="1" required><div class="hint">Use 0 para permitir sites ilimitados.</div></div>
        <div class="field"><label for="days">Validade em dias</label><input id="days" name="days" type="number" min="0" value="0" required><div class="hint">Use 0 para uma licença vitalícia.</div></div>
        <div class="field"><label for="customer_name">Nome do cliente</label><input id="customer_name" name="customer_name" maxlength="128" placeholder="Nome ou empresa"></div>
        <div class="field"><label for="customer_email">E-mail</label><input id="customer_email" name="customer_email" type="email" maxlength="160" placeholder="cliente@exemplo.com"></div>
        <div class="field full"><label for="payment_id">Referência do pagamento <span style="font-weight:400;color:#919cad">(opcional)</span></label><input id="payment_id" name="payment_id" maxlength="64" placeholder="ID do pedido ou pagamento"></div>
      </div>
      <div class="form-footer"><span class="hint">A licença ficará ativa assim que for criada.</span><button class="primary" type="submit">＋&nbsp; Criar licença</button></div>
    </form>
  </details>

  <section class="panel">
    <div class="panel-head"><div><div class="section-kicker">Base de clientes</div><h2 class="panel-title">Todas as licenças</h2><p class="panel-description">Pesquise por chave, cliente, e-mail ou pagamento e filtre pelo estado.</p></div></div>
    <div class="license-filter"><form method="get" action="<?= site_url('admin/licenses') ?>"><div class="search-wrap"><span class="search-icon">⌕</span><input class="search-input" type="search" name="q" value="<?= esc($query) ?>" placeholder="Buscar licenças…" aria-label="Buscar licenças"></div><select class="select-small" name="status" aria-label="Filtrar por estado"><option value=""<?= $statusFilter === '' ? ' selected' : '' ?>>Todos os estados</option><option value="valid"<?= $statusFilter === 'valid' ? ' selected' : '' ?>>Válidas</option><option value="expired"<?= $statusFilter === 'expired' ? ' selected' : '' ?>>Expiradas</option><option value="disabled"<?= $statusFilter === 'disabled' ? ' selected' : '' ?>>Desativadas</option><option value="inactive"<?= $statusFilter === 'inactive' ? ' selected' : '' ?>>Inativas</option></select><button class="secondary filter-button" type="submit">Filtrar</button></form><span class="license-count"><?= esc($count) ?> encontrada(s)</span></div>
    <div class="table-scroll license-table"><table class="data-table"><thead><tr><th>Licença / Cliente</th><th>Estado</th><th>Limite</th><th>Validade</th><th style="text-align:right">Ação</th></tr></thead><tbody>
    <?php foreach ($licenses as $license): ?>
      <?php $status = (string) $license['status']; $statusClass = in_array($status, ['valid','disabled','inactive','expired'], true) ? $status : 'other'; ?>
      <tr><td><a class="license-key" style="text-decoration:none" href="<?= site_url('admin/licenses/' . $license['id']) ?>"><?= esc($license['license_key']) ?></a><span class="subcell customer"><?= esc($license['customer_name'] ?: 'Sem cliente') ?></span><?php if ($license['customer_email']): ?><span class="subcell"><?= esc($license['customer_email']) ?></span><?php endif ?><?php if ($license['payment_id']): ?><span class="subcell">Pagamento: <?= esc($license['payment_id']) ?></span><?php endif ?></td><td><span class="status status-<?= esc($statusClass) ?>"><?= esc($statusLabels[$status] ?? ucfirst($status)) ?></span></td><td><?= esc((int) $license['license_limit'] === 0 ? 'Ilimitado' : $license['license_limit']) ?></td><td><?= esc($license['expires_at'] ?: 'Vitalícia') ?></td><td><div class="license-actions"><button type="button" class="icon-button" data-copy="<?= esc($license['license_key']) ?>" title="Copiar chave" aria-label="Copiar chave">⧉</button><form method="post" action="<?= site_url('admin/licenses/' . $license['id'] . '/status') ?>" onsubmit="return confirm('Confirmar alteração do acesso desta licença?')"><?= $csrf ?><input type="hidden" name="status" value="<?= $status === 'disabled' ? 'valid' : 'disabled' ?>"><button class="<?= $status === 'disabled' ? 'secondary' : 'quiet' ?>" style="padding:6px 9px;font-size:10px" type="submit"><?= $status === 'disabled' ? 'Ativar' : 'Desativar' ?></button></form></div></td></tr>
    <?php endforeach ?>
    <?php if (! $licenses): ?><tr><td colspan="5" class="empty-state"><strong>Nenhuma licença encontrada</strong><?= $query !== '' || $statusFilter !== '' ? 'Tente remover alguns filtros.' : 'Crie a primeira licença usando o botão acima.' ?></td></tr><?php endif ?>
    </tbody></table></div>
    <footer class="page-nav"><span class="page-nav-info">Mostrando <?= esc($start) ?>–<?= esc($end) ?> de <?= esc($count) ?></span><?php if ($totalPages > 1): ?><nav class="page-nav-links" aria-label="Paginação"><a class="page-link<?= $page <= 1 ? ' disabled' : '' ?>" href="<?= esc($previousUrl) ?>" aria-label="Página anterior">‹</a><?php foreach ($pageLinks as $link): ?><a class="page-link<?= $link['number'] === $page ? ' current' : '' ?>" href="<?= esc($link['url']) ?>"<?= $link['number'] === $page ? ' aria-current="page"' : '' ?>><?= esc($link['number']) ?></a><?php endforeach ?><a class="page-link<?= $page >= $totalPages ? ' disabled' : '' ?>" href="<?= esc($nextUrl) ?>" aria-label="Próxima página">›</a></nav><?php endif ?></footer>
  </section>
</main>
</div>
<script>document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(button.dataset.copy);const old=button.textContent;button.textContent='✓';setTimeout(()=>button.textContent=old,1200)}catch{button.title='Não foi possível copiar automaticamente'}}));</script>
</body>
</html>
