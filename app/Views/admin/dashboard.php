<!doctype html>
<html lang="pt-BR"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Painel Key Server</title>
<style>
body{margin:0;background:#0f172a;color:#e2e8f0;font:15px system-ui;padding:28px}h1,h2{margin-top:0}.cards{display:flex;gap:14px;flex-wrap:wrap;margin:24px 0}.card,section{background:#1e293b;border-radius:12px;padding:20px;margin:18px 0}.card{min-width:130px}.value{font-size:30px;font-weight:bold}label{display:block;margin:10px 0 4px}input{padding:9px;background:#0f172a;color:white;border:1px solid #475569;border-radius:6px}button{padding:9px 13px;border:0;border-radius:7px;background:#38bdf8;font-weight:600;cursor:pointer}.muted{color:#94a3b8}.success{color:#86efac}.error{color:#fca5a5}.token{overflow-wrap:anywhere}table{width:100%;border-collapse:collapse}td,th{text-align:left;padding:9px;border-bottom:1px solid #334155}form.inline{display:inline}code{overflow-wrap:anywhere}
</style>
<h1>Key Server</h1><p>Olá, <?= esc($username) ?>.</p>
<?php if (session()->getFlashdata('admin_message')): ?><p class="success"><?= esc(session()->getFlashdata('admin_message')) ?></p><?php endif ?>
<?php if (session()->getFlashdata('admin_error')): ?><p class="error"><?= esc(session()->getFlashdata('admin_error')) ?></p><?php endif ?>
<section class="cards"><div class="card">Licenças<div class="value"><?= esc($licenses) ?></div></div><div class="card">Válidas<div class="value"><?= esc($active) ?></div></div><div class="card">Ativações<div class="value"><?= esc($sites) ?></div></div><div class="card">Versão<div class="value" style="font-size:20px"><?= esc($version) ?></div></div></section>
<section><h2>Atualizar Key Server</h2><p class="muted">Envie o ZIP anexado à Release do GitHub. O painel preserva o banco, o arquivo .env, o bloqueio do instalador e a pasta writable. Os arquivos substituídos são guardados em writable/updates/backups.</p><form method="post" enctype="multipart/form-data" action="<?= site_url('admin/update') ?>"><?= $csrf ?><label>Pacote de atualização (.zip, até 100 MB)</label><input type="file" name="package" accept=".zip,application/zip" required><p><button>Fazer backup e atualizar</button></p></form>
<?php if ($updates): ?><h3>Atualizações aplicadas</h3><div style="overflow:auto"><table><thead><tr><th>Versão</th><th>Arquivos</th><th>Data</th></tr></thead><tbody><?php foreach ($updates as $update): ?><tr><td><?= esc($update['version']) ?></td><td><?= esc($update['files_updated']) ?></td><td><?= esc($update['applied_at']) ?></td></tr><?php endforeach ?></tbody></table></div><?php else: ?><p class="muted">Ainda não há atualizações registradas.</p><?php endif ?></section>
<section><h2>Criar licença</h2><form method="post" action="<?= site_url('admin/licenses') ?>"><?= $csrf ?>
<label>Chave (deixe vazia para gerar)</label><input name="license_key" maxlength="128">
<label>Limite de sites (0 = ilimitado)</label><input name="license_limit" type="number" min="0" value="1" required>
<label>Duração em dias (0 = vitalícia)</label><input name="days" type="number" min="0" value="0" required>
<label>Cliente</label><input name="customer_name" maxlength="128">
<label>E-mail</label><input name="customer_email" type="email" maxlength="160">
<label>Pagamento</label><input name="payment_id" maxlength="64">
<p><button>Criar licença</button></p></form></section>
<section><h2>Licenças recentes</h2><div style="overflow:auto"><table><thead><tr><th>Chave</th><th>Cliente</th><th>Estado</th><th>Limite</th><th>Expira</th><th>Ação</th></tr></thead><tbody>
<?php foreach ($recentLicenses as $license): ?><tr><td><code><?= esc($license['license_key']) ?></code></td><td><?= esc($license['customer_name']) ?></td><td><?= esc($license['status']) ?></td><td><?= esc($license['license_limit'] === '0' ? 'Ilimitado' : $license['license_limit']) ?></td><td><?= esc($license['expires_at'] ?: 'Vitalícia') ?></td><td><form class="inline" method="post" action="<?= site_url('admin/licenses/' . $license['id'] . '/status') ?>"><?= $csrf ?><input type="hidden" name="status" value="<?= $license['status'] === 'disabled' ? 'valid' : 'disabled' ?>"><button><?= $license['status'] === 'disabled' ? 'Ativar' : 'Desativar' ?></button></form></td></tr><?php endforeach ?>
<?php if (!$recentLicenses): ?><tr><td colspan="6" class="muted">Ainda não há licenças cadastradas.</td></tr><?php endif ?>
</tbody></table></div></section>
<section><h2>Token da API administrativa</h2><p class="muted">Use no cabeçalho Authorization: Bearer. Mantenha este token em segredo.</p><p class="token"><code><?= esc($apiToken) ?></code></p></section>
<form method="post" action="<?= site_url('admin/logout') ?>"><?= $csrf ?><button>Sair</button></form>
</html>
