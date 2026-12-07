<?php

use CodeIgniter\Database\BaseConnection;

return static function (BaseConnection $db): void {
    if (! $db->fieldExists('locale', 'admin_users')) {
        $db->query("ALTER TABLE admin_users ADD COLUMN locale VARCHAR(10) NOT NULL DEFAULT 'pt-BR' AFTER active");
    }
};
