<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Adds api_tokens.user_id → users.id FK for databases created before the FK
 * was included in the base migration. No-op when the constraint already exists.
 */
class AddApiTokensForeignKey extends Migration
{
    public function up()
    {
        $driver = $this->db->DBDriver;

        if ($driver === 'SQLite3') {
            // SQLite cannot reliably ALTER-add FKs; fresh installs get it from
            // the base migration when foreignKeys=true.
            return;
        }

        if ($driver === 'MySQLi' || $driver === 'MySQL') {
            $exists = $this->db->query(
                "SELECT CONSTRAINT_NAME FROM information_schema.TABLE_CONSTRAINTS
                 WHERE TABLE_SCHEMA = DATABASE()
                   AND TABLE_NAME = 'api_tokens'
                   AND CONSTRAINT_TYPE = 'FOREIGN KEY'
                   AND CONSTRAINT_NAME = 'api_tokens_user_id_foreign'"
            )->getResult();

            if ($exists !== []) {
                return;
            }

            $this->db->query(
                'ALTER TABLE api_tokens
                 ADD CONSTRAINT api_tokens_user_id_foreign
                 FOREIGN KEY (user_id) REFERENCES users(id)
                 ON DELETE CASCADE ON UPDATE CASCADE'
            );
        }
    }

    public function down()
    {
        $driver = $this->db->DBDriver;
        if ($driver === 'MySQLi' || $driver === 'MySQL') {
            try {
                $this->db->query('ALTER TABLE api_tokens DROP FOREIGN KEY api_tokens_user_id_foreign');
            } catch (\Throwable $e) {
                // ignore
            }
        }
    }
}
