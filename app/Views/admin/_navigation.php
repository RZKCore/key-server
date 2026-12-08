<?php
$active = $active ?? '';
$items = [
    ['overview', 'admin', '◫', 'Admin.navigation.overview'],
    ['licenses', 'admin/licenses', '▤', 'Admin.navigation.licenses'],
    ['activations', 'admin/activations', '◎', 'Admin.navigation.activations'],
    ['logs', 'admin/logs', '≡', 'Admin.navigation.logs'],
    ['blocked', 'admin/blocked-targets', '⊘', 'Admin.navigation.blocked'],
    ['theme', 'admin/theme', '◈', 'Admin.navigation.theme'],
    ['products', 'admin/products', '▣', 'Admin.navigation.products'],
    ['updates', 'admin/updates', '↻', 'Admin.navigation.updates'],
    ['integrations', 'admin/integrations', '⌘', 'Admin.navigation.integrations'],
    ['settings', 'admin/settings', '⚙', 'Admin.navigation.settings'],
];
?>
<nav class="nav">
  <?php foreach ($items as [$id, $route, $icon, $label]): ?>
    <a href="<?= site_url($route) ?>" class="<?= $active === $id ? 'active' : '' ?>"<?= $active === $id ? ' aria-current="page"' : '' ?>><span class="nav-icon" aria-hidden="true"><?= $icon ?></span><?= lang($label) ?></a>
  <?php endforeach ?>
</nav>
