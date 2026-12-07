<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#101827">
<title>Painel | Key Server</title>
<style>
:root{color-scheme:light;--ink:#172235;--muted:#718096;--line:#e7ebf1;--canvas:#f5f7fb;--card:#fff;--nav:#101827;--nav-muted:#aab5c7;--accent:#5865e8;--accent-dark:#4552d3;--green:#0e9f6e;--red:#d84b5b;--amber:#b7791f;--shadow:0 8px 30px rgba(25,39,62,.055)}
*{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--canvas);color:var(--ink);font:14px/1.5 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}button,input,select{font:inherit}button{cursor:pointer}.shell{min-height:100vh}.sidebar{position:fixed;inset:0 auto 0 0;width:248px;background:var(--nav);color:#fff;padding:27px 17px;display:flex;flex-direction:column;z-index:5}.brand{display:flex;align-items:center;gap:11px;padding:2px 9px 30px}.brand-mark{width:38px;height:38px;border-radius:12px;background:linear-gradient(145deg,#7c86ff,#4e5bd5);display:grid;place-items:center;font-size:15px;font-weight:800;letter-spacing:-1px;box-shadow:0 7px 20px #5865e855}.brand-name{font-size:15px;font-weight:750;letter-spacing:.1px}.brand-caption{display:block;color:var(--nav-muted);font-size:11px;margin-top:1px}.nav-label{padding:8px 12px;color:#718096;text-transform:uppercase;font-size:10px;font-weight:750;letter-spacing:1.2px}.nav{display:grid;gap:5px}.nav a{display:flex;align-items:center;gap:12px;color:var(--nav-muted);text-decoration:none;padding:11px 12px;border-radius:9px;font-weight:600;transition:.18s}.nav a:hover,.nav a.active{background:#202b40;color:#fff}.nav a.active{box-shadow:inset 3px 0 #7c86ff}.nav-icon{width:18px;text-align:center;font-size:16px}.sidebar-bottom{margin-top:auto;border-top:1px solid #263247;padding:17px 8px 0;color:var(--nav-muted);font-size:12px}.sidebar-bottom strong{display:block;color:#e7edf7;font-size:12px;margin-bottom:3px}.main{margin-left:248px;min-height:100vh;padding:30px clamp(20px,4vw,58px) 52px;max-width:1660px}.topbar{display:flex;justify-content:space-between;align-items:center;gap:18px;margin-bottom:27px}.crumb{color:var(--muted);font-size:12px}.top-actions{display:flex;align-items:center;gap:12px}.user-chip{display:flex;align-items:center;gap:10px;color:#39465a;font-weight:650}.avatar{width:34px;height:34px;border-radius:50%;background:#e8eaff;color:#4f5bd5;display:grid;place-items:center;font-size:12px;font-weight:800}.logout{border:1px solid var(--line);background:#fff;color:#536176;padding:8px 11px;border-radius:8px;font-size:12px;font-weight:650}.logout:hover{border-color:#c9d0dc;color:var(--ink)}.page-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;margin:0 0 23px}.eyebrow{color:var(--accent);font-size:11px;text-transform:uppercase;font-weight:800;letter-spacing:1.1px;margin-bottom:7px}.page-heading h1{margin:0;font-size:28px;letter-spacing:-.8px;line-height:1.2}.page-heading p{margin:8px 0 0;color:var(--muted);font-size:14px}.version-pill{display:inline-flex;align-items:center;gap:8px;border:1px solid #e1e5fb;background:#f0f1ff;color:#4c58c7;padding:8px 11px;border-radius:999px;font-weight:700;font-size:12px;white-space:nowrap}.version-dot{width:7px;height:7px;background:#5865e8;border-radius:50%}.notice{display:flex;align-items:flex-start;gap:11px;padding:13px 15px;border-radius:10px;margin:0 0 17px;border:1px solid}.notice-success{background:#ecfdf5;border-color:#bbf0d5;color:#08734f}.notice-error{background:#fff1f2;border-color:#ffd0d5;color:#a82e3f}.notice-icon{font-weight:900}.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:20px}.stat,.panel{background:var(--card);border:1px solid var(--line);border-radius:13px;box-shadow:var(--shadow)}.stat{padding:19px 20px;display:flex;justify-content:space-between;align-items:flex-start;min-height:112px}.stat-label{font-size:12px;color:var(--muted);font-weight:650}.stat-value{font-size:29px;letter-spacing:-1px;font-weight:760;margin-top:6px;line-height:1.1}.stat-note{font-size:11px;color:#8a96a8;margin-top:8px}.stat-icon{width:38px;height:38px;border-radius:11px;background:#eef0ff;color:#5865e8;display:grid;place-items:center;font-size:18px}.layout{display:grid;grid-template-columns:minmax(0,1.55fr) minmax(280px,.85fr);gap:18px;align-items:start}.stack{display:grid;gap:18px}.panel{padding:21px 22px}.panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:15px;margin-bottom:17px}.panel-title{font-size:16px;letter-spacing:-.2px;margin:0;font-weight:740}.panel-description{font-size:12px;color:var(--muted);margin:5px 0 0;max-width:680px}.section-kicker{font-size:10px;color:#8995a7;font-weight:750;text-transform:uppercase;letter-spacing:1px;margin-bottom:5px}.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:13px 14px}.field{min-width:0}.field.full{grid-column:1/-1}.field label{display:block;font-size:12px;font-weight:670;color:#39465a;margin-bottom:6px}.field input,.field select,.search-input{width:100%;height:39px;border:1px solid #dce2eb;border-radius:8px;padding:0 11px;background:#fff;color:var(--ink);outline:none;transition:border-color .16s,box-shadow .16s}.field input:focus,.field select:focus,.search-input:focus{border-color:#858df0;box-shadow:0 0 0 3px #5865e81a}.field input::placeholder{color:#a5afbd}.hint{font-size:10px;color:#8c98aa;margin-top:5px}.primary,.secondary,.quiet,.danger-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;border-radius:8px;padding:9px 13px;font-weight:700;border:1px solid transparent;transition:.15s}.primary{background:var(--accent);color:#fff}.primary:hover{background:var(--accent-dark);transform:translateY(-1px)}.secondary{background:#f1f2ff;border-color:#e0e2ff;color:#4f5bd0}.secondary:hover{background:#e8eaff}.quiet{background:#fff;border-color:var(--line);color:#57657a}.quiet:hover{background:#f8f9fc}.danger-button{background:#fff5f5;border-color:#ffe0e0;color:#bd3d4c}.danger-button:hover{background:#ffe9eb}.form-footer{margin-top:16px;display:flex;align-items:center;justify-content:space-between;gap:12px}.form-footer .hint{margin:0}.license-toolbar{display:flex;gap:9px;align-items:center;margin-bottom:13px}.search-wrap{position:relative;flex:1}.search-wrap .search-input{padding-left:34px}.search-icon{position:absolute;left:11px;top:10px;color:#8c98aa}.select-small{height:39px;border:1px solid #dce2eb;border-radius:8px;padding:0 10px;background:#fff;color:#536176}.table-scroll{overflow:auto;margin:0 -4px}.data-table{border-collapse:collapse;width:100%;min-width:650px;text-align:left}.data-table th{padding:10px 11px;color:#8b97a8;font-size:10px;text-transform:uppercase;letter-spacing:.7px;font-weight:750;border-bottom:1px solid var(--line);white-space:nowrap}.data-table td{padding:12px 11px;border-bottom:1px solid #eef1f5;font-size:12px;vertical-align:middle}.data-table tr:last-child td{border-bottom:0}.data-table tbody tr:hover{background:#fafbfe}.license-key{font-family:ui-monospace,SFMono-Regular,Consolas,monospace;font-size:11px;color:#354256;font-weight:650;white-space:nowrap}.customer{font-weight:650;color:#39465a}.subcell{display:block;font-size:10px;color:#929daf;margin-top:2px}.status{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:4px 8px;font-size:10px;font-weight:750;white-space:nowrap}.status:before{content:"";width:6px;height:6px;border-radius:50%;background:currentColor}.status-valid{background:#eafaf2;color:#13865e}.status-disabled,.status-inactive{background:#fff0f0;color:#c44553}.status-expired{background:#fff7e8;color:#a96b10}.status-other{background:#f0f2f6;color:#697589}.row-actions{display:flex;gap:6px;justify-content:flex-end}.icon-button{width:29px;height:29px;border:1px solid var(--line);background:white;border-radius:7px;color:#637087;display:grid;place-items:center}.icon-button:hover{background:#f4f5ff;border-color:#d8dcff;color:#4f5bd0}.empty-state{text-align:center;color:#8d98a8;padding:25px 10px!important}.empty-state strong{display:block;color:#536176;margin-bottom:4px}.file-drop{display:block;border:1px dashed #cbd3e1;background:#fafbfe;border-radius:10px;padding:15px;margin-top:14px;transition:.16s}.file-drop:hover,.file-drop.has-file{border-color:#858df0;background:#f8f8ff}.file-row{display:flex;align-items:center;gap:12px}.file-icon{width:38px;height:38px;flex:none;border-radius:10px;background:#eef0ff;color:#5865e8;display:grid;place-items:center;font-weight:800}.file-copy{min-width:0;flex:1}.file-copy strong{display:block;font-size:12px;color:#3d4a5f}.file-copy small{display:block;color:#909bad;font-size:10px;margin-top:3px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.file-choose{color:#4f5bd0;font-size:11px;font-weight:750;white-space:nowrap}.file-drop input{position:absolute;width:1px;height:1px;opacity:0;pointer-events:none}.update-actions{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:13px}.update-limit{font-size:10px;color:#8e99aa}.history{display:grid;gap:0;margin-top:12px}.history-row{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:11px 0;border-top:1px solid #eef1f5}.history-row:first-child{border-top:0}.history-version{font-size:12px;font-weight:700;color:#39465a}.history-meta{font-size:10px;color:#919cad;margin-top:2px}.history-count{background:#f2f4f8;color:#657187;border-radius:7px;padding:4px 7px;font-size:10px;font-weight:700;white-space:nowrap}.token-field{display:flex;gap:8px;margin-top:13px}.token-field input{flex:1;min-width:0;border:1px solid #dce2eb;border-radius:8px;padding:0 11px;height:39px;background:#f8f9fc;color:#48566c;font:11px ui-monospace,SFMono-Regular,Consolas,monospace}.token-warning{display:flex;gap:8px;align-items:flex-start;color:#8a6b30;background:#fffbeb;border:1px solid #f7e9bd;border-radius:8px;padding:10px 11px;font-size:10px;margin-top:12px}.api-meta{font-size:10px;color:#919cad;margin-top:9px}.mobile-top{display:none}
@media(max-width:1100px){.layout{grid-template-columns:minmax(0,1.25fr) minmax(260px,.85fr)}.main{padding-left:28px;padding-right:28px}.sidebar{width:220px}.main{margin-left:220px}}
@media(max-width:820px){.sidebar{position:static;width:auto;height:auto;padding:12px 16px;display:block}.brand{padding:0}.brand-mark{width:34px;height:34px}.nav-label,.sidebar-bottom{display:none}.nav{display:flex;gap:4px;overflow-x:auto;margin-top:12px}.nav a{white-space:nowrap;padding:8px 10px;font-size:11px}.main{margin:0;padding:22px 17px 38px}.topbar{margin-bottom:20px}.layout{grid-template-columns:1fr}.stack{gap:16px}.stats{gap:10px}.stat{padding:15px;min-height:98px}.stat-value{font-size:25px}.page-heading h1{font-size:24px}}
@media(max-width:560px){.main{padding:18px 13px 30px}.topbar{align-items:flex-start}.crumb{padding-top:8px}.top-actions{gap:8px}.user-chip{font-size:11px}.logout{padding:7px 8px}.page-heading{align-items:flex-start;flex-direction:column;gap:10px}.page-heading h1{font-size:23px}.stats{grid-template-columns:1fr 1fr}.stat:last-child{grid-column:1/-1}.stat:last-child .stat-icon{display:grid}.panel{padding:17px 14px}.form-grid{grid-template-columns:1fr}.field.full{grid-column:auto}.license-toolbar{align-items:stretch;flex-direction:column}.select-small{width:100%}.form-footer{align-items:flex-start;flex-direction:column}.form-footer .primary{width:100%}.update-actions{align-items:flex-start;flex-direction:column}.update-actions .primary{width:100%}.token-field{flex-wrap:wrap}.token-field input{flex-basis:100%}.token-field button{flex:1}}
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
  <nav class="nav">
    <a class="active" href="#inicio"><span class="nav-icon">◫</span>Visão geral</a>
    <a href="#licencas"><span class="nav-icon">▤</span>Licenças</a>
    <a href="#atualizacoes"><span class="nav-icon">↻</span>Atualizações</a>
    <a href="#integracao"><span class="nav-icon">⌘</span>Integração API</a>
  </nav>
  <div class="sidebar-bottom"><strong>Key Server</strong>Gerencie licenças e versões do seu servidor.</div>
</aside>

<main class="main" id="inicio">
  <header class="topbar">
    <div class="crumb">Painel <span aria-hidden="true">/</span> Visão geral</div>
    <div class="top-actions"><div class="user-chip"><span class="avatar"><?= esc($initials) ?></span><span><?= esc($username) ?></span></div><form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button class="logout" type="submit">Sair&nbsp; ↗</button></form></div>
  </header>

  <section class="page-heading">
    <div><div class="eyebrow">Workspace</div><h1>Visão geral</h1><p>Gerencie suas licenças, acompanhe as ativações e mantenha o servidor atualizado.</p></div>
    <div class="version-pill"><span class="version-dot"></span>Key Server <?= esc($version) ?></div>
  </section>

  <?php if (session()->getFlashdata('admin_message')): ?><div class="notice notice-success" role="status"><span class="notice-icon">✓</span><span><?= esc(session()->getFlashdata('admin_message')) ?></span></div><?php endif ?>
  <?php if (session()->getFlashdata('admin_error')): ?><div class="notice notice-error" role="alert"><span class="notice-icon">!</span><span><?= esc(session()->getFlashdata('admin_error')) ?></span></div><?php endif ?>

  <section class="stats" aria-label="Indicadores">
    <article class="stat"><div><div class="stat-label">Total de licenças</div><div class="stat-value"><?= esc($licenses) ?></div><div class="stat-note">Licenças cadastradas no servidor</div></div><div class="stat-icon">▤</div></article>
    <article class="stat"><div><div class="stat-label">Licenças válidas</div><div class="stat-value"><?= esc($active) ?></div><div class="stat-note">Prontas para validação</div></div><div class="stat-icon">✓</div></article>
    <article class="stat"><div><div class="stat-label">Sites ativados</div><div class="stat-value"><?= esc($sites) ?></div><div class="stat-note">Ativações registradas</div></div><div class="stat-icon">◎</div></article>
  </section>

  <div class="layout">
    <div class="stack">
      <section class="panel" id="licencas">
        <div class="panel-head"><div><div class="section-kicker">Acesso</div><h2 class="panel-title">Criar licença</h2><p class="panel-description">Cadastre uma chave e associe os dados do cliente.</p></div></div>
        <form method="post" action="<?= site_url('admin/licenses') ?>">
          <?= $csrf ?>
          <div class="form-grid">
            <div class="field full"><label for="license_key">Chave da licença</label><input id="license_key" name="license_key" maxlength="128" placeholder="Deixe vazio para gerar automaticamente"><div class="hint">A chave deve ser única. Se ficar vazia, uma chave segura será criada.</div></div>
            <div class="field"><label for="license_limit">Limite de sites</label><input id="license_limit" name="license_limit" type="number" min="0" value="1" required><div class="hint">Use 0 para permitir sites ilimitados.</div></div>
            <div class="field"><label for="days">Validade em dias</label><input id="days" name="days" type="number" min="0" value="0" required><div class="hint">Use 0 para uma licença vitalícia.</div></div>
            <div class="field"><label for="customer_name">Nome do cliente</label><input id="customer_name" name="customer_name" maxlength="128" placeholder="Nome ou empresa"></div>
            <div class="field"><label for="customer_email">E-mail</label><input id="customer_email" name="customer_email" type="email" maxlength="160" placeholder="cliente@exemplo.com"></div>
            <div class="field full"><label for="payment_id">Referência do pagamento <span style="font-weight:400;color:#919cad">(opcional)</span></label><input id="payment_id" name="payment_id" maxlength="64" placeholder="ID do pedido ou pagamento"></div>
          </div>
          <div class="form-footer"><span class="hint">A licença será ativada assim que for criada.</span><button class="primary" type="submit">＋&nbsp; Criar licença</button></div>
        </form>
      </section>

      <section class="panel">
        <div class="panel-head"><div><div class="section-kicker">Gerenciamento</div><h2 class="panel-title">Licenças recentes</h2><p class="panel-description">Pesquise clientes e altere o estado das chaves cadastradas.</p></div></div>
        <div class="license-toolbar"><div class="search-wrap"><span class="search-icon">⌕</span><input class="search-input" id="licenseSearch" type="search" placeholder="Buscar por chave, cliente ou e-mail" aria-label="Buscar licenças"></div><select class="select-small" id="statusFilter" aria-label="Filtrar por estado"><option value="">Todos os estados</option><option value="valid">Válida</option><option value="disabled">Desativada</option><option value="inactive">Inativa</option><option value="expired">Expirada</option></select></div>
        <div class="table-scroll"><table class="data-table" id="licenseTable"><thead><tr><th>Licença / Cliente</th><th>Estado</th><th>Limite</th><th>Validade</th><th style="text-align:right">Ação</th></tr></thead><tbody>
        <?php foreach ($recentLicenses as $license): ?>
          <?php $status = (string) $license['status']; $statusClass = in_array($status, ['valid','disabled','inactive','expired'], true) ? $status : 'other'; $searchText = strtolower(trim((string) $license['license_key'] . ' ' . (string) $license['customer_name'] . ' ' . (string) $license['customer_email'])); ?>
          <tr data-license-row data-status="<?= esc($status) ?>" data-search="<?= esc($searchText) ?>">
            <td><span class="license-key"><?= esc($license['license_key']) ?></span><span class="subcell customer"><?= esc($license['customer_name'] ?: 'Sem cliente') ?></span><?php if ($license['customer_email']): ?><span class="subcell"><?= esc($license['customer_email']) ?></span><?php endif ?></td>
            <td><span class="status status-<?= esc($statusClass) ?>"><?= esc($statusLabels[$status] ?? ucfirst($status)) ?></span></td>
            <td><?= esc($license['license_limit'] === '0' ? 'Ilimitado' : $license['license_limit']) ?></td>
            <td><?= esc($license['expires_at'] ?: 'Vitalícia') ?></td>
            <td><div class="row-actions"><button type="button" class="icon-button" data-copy="<?= esc($license['license_key']) ?>" title="Copiar chave" aria-label="Copiar chave">⧉</button><form method="post" action="<?= site_url('admin/licenses/' . $license['id'] . '/status') ?>"><?= $csrf ?><input type="hidden" name="status" value="<?= $status === 'disabled' ? 'valid' : 'disabled' ?>"><button class="<?= $status === 'disabled' ? 'secondary' : 'quiet' ?>" style="padding:6px 9px;font-size:10px" type="submit"><?= $status === 'disabled' ? 'Ativar' : 'Desativar' ?></button></form></div></td>
          </tr>
        <?php endforeach ?>
        <tr id="noLicenses"<?= $recentLicenses ? ' hidden' : '' ?>><td colspan="5" class="empty-state"><strong>Nenhuma licença cadastrada</strong>Crie sua primeira licença usando o formulário acima.</td></tr>
        <tr id="noSearchResults" hidden><td colspan="5" class="empty-state"><strong>Nenhum resultado</strong>Tente outro termo ou altere o filtro de estado.</td></tr>
        </tbody></table></div>
      </section>
    </div>

    <div class="stack">
      <section class="panel" id="atualizacoes">
        <div class="panel-head"><div><div class="section-kicker">Manutenção</div><h2 class="panel-title">Atualizar servidor</h2><p class="panel-description">Instale uma Release sem reinstalar o sistema nem remover licenças.</p></div></div>
        <form method="post" enctype="multipart/form-data" action="<?= site_url('admin/update') ?>" id="updateForm">
          <?= $csrf ?>
          <label class="file-drop" id="fileDrop" for="updatePackage"><span class="file-row"><span class="file-icon">ZIP</span><span class="file-copy"><strong id="fileName">Escolha o pacote da Release</strong><small id="fileHint">ZIP oficial do GitHub · até 100 MB</small></span><span class="file-choose">Procurar</span></span><input id="updatePackage" type="file" name="package" accept=".zip,application/zip" required></label>
          <div class="update-actions"><span class="update-limit">Backup automático antes de aplicar.</span><button class="primary" id="updateButton" type="submit">↻&nbsp; Fazer backup e atualizar</button></div>
        </form>
        <div style="margin-top:18px;padding-top:15px;border-top:1px solid #eef1f5"><div class="section-kicker">Histórico</div>
        <?php if ($updates): ?><div class="history"><?php foreach ($updates as $update): ?><div class="history-row"><div><div class="history-version"><?= esc($update['version']) ?></div><div class="history-meta"><?= esc($update['applied_at']) ?></div></div><span class="history-count"><?= esc($update['files_updated']) ?> arquivos</span></div><?php endforeach ?></div><?php else: ?><p class="panel-description" style="margin-top:8px">As versões aplicadas aparecerão aqui.</p><?php endif ?>
        </div>
      </section>

      <section class="panel" id="integracao">
        <div class="panel-head"><div><div class="section-kicker">Desenvolvedores</div><h2 class="panel-title">Token da API</h2><p class="panel-description">Use no cabeçalho <code>Authorization: Bearer</code> das chamadas administrativas.</p></div></div>
        <div class="token-field"><input id="apiToken" type="password" value="<?= esc($apiToken) ?>" readonly aria-label="Token administrativo"><button class="quiet" type="button" id="toggleToken">Mostrar</button><button class="secondary" type="button" data-copy-token>Copiar</button></div>
        <div class="token-warning"><span>!</span><span>Este token permite administrar licenças. Compartilhe somente com integrações confiáveis.</span></div>
        <div class="api-meta">Endpoint administrativo: <code>/api_admin.php</code></div>
      </section>
    </div>
  </div>
</main>
</div>
<script>
(()=>{
 const search=document.getElementById('licenseSearch'),filter=document.getElementById('statusFilter'),rows=[...document.querySelectorAll('[data-license-row]')],empty=document.getElementById('noLicenses'),none=document.getElementById('noSearchResults');
 const applyFilter=()=>{const q=(search.value||'').trim().toLowerCase(),s=filter.value;let shown=0;rows.forEach(row=>{const ok=(!q||row.dataset.search.includes(q))&&(!s||row.dataset.status===s);row.hidden=!ok;if(ok)shown++});empty.hidden=rows.length>0;none.hidden=rows.length===0||shown>0};
 search.addEventListener('input',applyFilter);filter.addEventListener('change',applyFilter);
 document.querySelectorAll('[data-copy]').forEach(button=>button.addEventListener('click',async()=>{try{await navigator.clipboard.writeText(button.dataset.copy);const old=button.textContent;button.textContent='✓';setTimeout(()=>button.textContent=old,1200)}catch{button.title='Não foi possível copiar automaticamente'}}));
 const token=document.getElementById('apiToken'),toggle=document.getElementById('toggleToken');toggle.addEventListener('click',()=>{const visible=token.type==='text';token.type=visible?'password':'text';toggle.textContent=visible?'Mostrar':'Ocultar'});
 document.querySelector('[data-copy-token]').addEventListener('click',async()=>{try{await navigator.clipboard.writeText(token.value);const button=document.querySelector('[data-copy-token]'),old=button.textContent;button.textContent='Copiado';setTimeout(()=>button.textContent=old,1300)}catch{token.focus();token.select()}});
 const input=document.getElementById('updatePackage'),drop=document.getElementById('fileDrop'),name=document.getElementById('fileName'),hint=document.getElementById('fileHint'),form=document.getElementById('updateForm'),submit=document.getElementById('updateButton');input.addEventListener('change',()=>{const file=input.files&&input.files[0];if(file){name.textContent=file.name;hint.textContent=(file.size/1024/1024).toFixed(1)+' MB · pronto para instalar';drop.classList.add('has-file')}else{name.textContent='Escolha o pacote da Release';hint.textContent='ZIP oficial do GitHub · até 100 MB';drop.classList.remove('has-file')}});form.addEventListener('submit',()=>{if(input.files&&input.files.length){submit.disabled=true;submit.textContent='Preparando atualização…'}});
})();
</script>
</body>
</html>
