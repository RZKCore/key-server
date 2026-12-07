<?php

use CodeIgniter\Database\BaseConnection;

return static function (BaseConnection $db): void {
    $db->query("CREATE TABLE IF NOT EXISTS keyserver_updates (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, version VARCHAR(64) NOT NULL, files_updated INT UNSIGNED NOT NULL DEFAULT 0, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, INDEX idx_keyserver_updates_applied(applied_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
};
