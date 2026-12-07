<?php

use CodeIgniter\Database\BaseConnection;

return static function (BaseConnection $db): void {
    if (! $db->fieldExists('active', 'admin_users')) {
        $db->query('ALTER TABLE admin_users ADD COLUMN active TINYINT(1) NOT NULL DEFAULT 1 AFTER password_hash');
    }
};
