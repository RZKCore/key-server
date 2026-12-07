<?php
declare(strict_types=1);

// Reference only. Use install.php to generate config.php with secure secrets.
return [
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'dooplay_keys',
        'user'    => 'CHANGE_ME',
        'pass'    => 'CHANGE_ME',
        'charset' => 'utf8mb4',
    ],
    'theme' => [
        'new_version' => '2.5.5',
        'url'         => 'https://example.com/dooplay',
        'package'     => '',
    ],
    'admin_pass_hash' => 'GENERATE_A_PASSWORD_HASH',
    'api_token' => 'GENERATE_A_RANDOM_TOKEN',
    // Add only the exact reverse proxy addresses or CIDR ranges you control.
    'trusted_proxies' => [],
];
