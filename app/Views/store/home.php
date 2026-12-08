<!doctype html>
<html lang="<?= esc(service('request')->getLocale()) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= esc(lang('Storefront.metaDescription')) ?>">
    <title><?= esc(lang('Storefront.title')) ?></title>
    <style>
        :root{color-scheme:light;--ink:#111a2d;--muted:#68758c;--line:#e2e8f2;--brand:#5d5ce2;--surface:#fff;--wash:#f5f7fc}
        *{box-sizing:border-box}body{margin:0;background:var(--wash);color:var(--ink);font:16px/1.55 Inter,ui-sans-serif,system-ui,-apple-system,"Segoe UI",sans-serif}
        a{color:inherit}.wrap{width:min(1160px,calc(100% - 40px));margin:auto}.top{height:78px;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid var(--line)}
        .brand{display:flex;align-items:center;gap:12px;text-decoration:none;font-size:18px;font-weight:800;letter-spacing:-.03em}.mark{display:grid;place-items:center;width:40px;height:40px;border-radius:13px;background:linear-gradient(145deg,#7774ff,#514dd8);color:#fff;box-shadow:0 8px 20px #5553cc35}
        .topnote{color:var(--muted);font-size:14px}.hero{padding:74px 0 54px;max-width:770px}.eyebrow{margin:0 0 14px;color:var(--brand);font-size:12px;font-weight:800;letter-spacing:.14em;text-transform:uppercase}
        h1{margin:0;font-size:clamp(38px,6vw,66px);line-height:1.04;letter-spacing:-.055em}.intro{margin:20px 0 0;color:var(--muted);font-size:19px;max-width:700px}
        .notice{display:flex;gap:14px;align-items:flex-start;margin:0 0 42px;padding:18px 20px;border:1px solid #dfe4ff;border-radius:16px;background:#f0f1ff;color:#343b72}.notice strong{display:block;margin-bottom:3px;color:#252b5e}.notice p{margin:0;font-size:14px}
        .sectionhead{display:flex;align-items:end;justify-content:space-between;gap:18px;margin-bottom:18px}.sectionhead h2{margin:0;font-size:25px;letter-spacing:-.035em}.sectionhead p{margin:5px 0 0;color:var(--muted)}
        .grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:16px}.product,.empty{padding:24px;border:1px solid var(--line);border-radius:18px;background:var(--surface);box-shadow:0 12px 35px #18294a08}
        .producttop{display:flex;align-items:center;gap:13px}.icon{display:grid;place-items:center;flex:none;width:46px;height:46px;border-radius:14px;background:#efefff;color:var(--brand);font-weight:800}.product h3{margin:0;font-size:19px}.version{display:inline-flex;margin-top:3px;color:var(--muted);font-size:13px}.product p{margin:20px 0;color:var(--muted);font-size:14px}.productlink{color:var(--brand);font-weight:700;text-decoration:none}.productlink:hover{text-decoration:underline}.empty{grid-column:1/-1;color:var(--muted)}
        footer{margin-top:72px;padding:22px 0;border-top:1px solid var(--line);color:var(--muted);font-size:13px}.footrow{display:flex;justify-content:space-between;gap:18px;flex-wrap:wrap}
        @media(max-width:620px){.top{height:68px}.topnote{font-size:12px}.hero{padding:54px 0 36px}.intro{font-size:17px}.sectionhead{align-items:start;flex-direction:column}.wrap{width:min(100% - 28px,1160px)}}
    </style>
</head>
<body>
<header class="wrap top">
    <a class="brand" href="<?= esc(site_url('/'), 'attr') ?>"><span class="mark" aria-hidden="true">RZK</span><span>RZK<span style="color:var(--brand)">STORE</span></span></a>
    <span class="topnote"><?= esc(lang('Storefront.headerNote')) ?></span>
</header>
<main class="wrap">
    <section class="hero">
        <p class="eyebrow"><?= esc(lang('Storefront.eyebrow')) ?></p>
        <h1><?= esc(lang('Storefront.heading')) ?></h1>
        <p class="intro"><?= esc(lang('Storefront.intro')) ?></p>
    </section>
    <aside class="notice" role="status">
        <span aria-hidden="true">✦</span>
        <div><strong><?= esc(lang('Storefront.noticeTitle')) ?></strong><p><?= esc(lang('Storefront.noticeBody')) ?></p></div>
    </aside>
    <section aria-labelledby="products-title">
        <div class="sectionhead"><div><h2 id="products-title"><?= esc(lang('Storefront.productsTitle')) ?></h2><p><?= esc(lang('Storefront.productsIntro')) ?></p></div></div>
        <div class="grid">
            <?php if ($products === []): ?>
                <div class="empty"><?= esc(lang('Storefront.empty')) ?></div>
            <?php else: ?>
                <?php foreach ($products as $product): ?>
                    <?php $infoUrl = (string) ($product['info_url'] ?? ''); $scheme = strtolower((string) parse_url($infoUrl, PHP_URL_SCHEME)); ?>
                    <article class="product">
                        <div class="producttop"><span class="icon" aria-hidden="true"><?= esc(strtoupper(substr((string) $product['name'], 0, 1))) ?></span><div><h3><?= esc($product['name']) ?></h3><span class="version"><?= esc(lang('Storefront.version')) ?> <?= esc($product['version']) ?></span></div></div>
                        <p><?= esc(lang('Storefront.productDescription')) ?></p>
                        <?php if (filter_var($infoUrl, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)): ?>
                            <a class="productlink" href="<?= esc($infoUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= esc(lang('Storefront.moreInfo')) ?> ↗</a>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>
</main>
<footer><div class="wrap footrow"><span>© <?= date('Y') ?> RZKCore · RZKStore</span><span><?= esc(lang('Storefront.footer')) ?></span></div></footer>
</body>
</html>
