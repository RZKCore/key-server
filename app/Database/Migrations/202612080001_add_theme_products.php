<?php

use CodeIgniter\Database\BaseConnection;

return static function (BaseConnection $db): void {
    $db->query("CREATE TABLE IF NOT EXISTS theme_products (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        product_slug VARCHAR(48) NOT NULL UNIQUE,
        name VARCHAR(128) NOT NULL,
        version VARCHAR(32) NOT NULL DEFAULT '1.0.0',
        info_url VARCHAR(2048) NOT NULL DEFAULT '',
        changelog TEXT NOT NULL,
        package_url VARCHAR(2048) NOT NULL DEFAULT '',
        package_file VARCHAR(255) NOT NULL DEFAULT '',
        github_owner VARCHAR(39) NOT NULL DEFAULT '',
        github_repo VARCHAR(100) NOT NULL DEFAULT '',
        github_prefix VARCHAR(80) NOT NULL DEFAULT '',
        active TINYINT(1) NOT NULL DEFAULT 1,
        updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    if (! $db->fieldExists('product_slug', 'licenses')) {
        $db->query("ALTER TABLE licenses ADD product_slug VARCHAR(48) NOT NULL DEFAULT 'dooplay' AFTER license_key");
        $db->query('CREATE INDEX idx_licenses_product ON licenses (product_slug)');
    }
    $settings = [];
    foreach ($db->table('app_settings')->whereIn('setting_key', ['theme_version', 'theme_url', 'package_url', 'package_file', 'changelog'])->get()->getResultArray() as $row) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    $db->table('theme_products')->ignore(true)->insert([
        'product_slug' => 'dooplay', 'name' => 'Dooplay',
        'version' => $settings['theme_version'] ?? '2.5.5',
        'info_url' => $settings['theme_url'] ?? '', 'changelog' => $settings['changelog'] ?? '',
        'package_url' => $settings['package_url'] ?? '', 'package_file' => $settings['package_file'] ?? '',
        'github_owner' => 'RZKCore', 'github_repo' => 'dooplay_by_rzkcore', 'github_prefix' => 'dooplay-', 'active' => 1,
    ]);
};
