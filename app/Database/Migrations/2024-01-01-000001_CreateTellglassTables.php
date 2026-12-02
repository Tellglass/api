<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTellglassTables extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'                      => ['type' => 'CHAR', 'constraint' => 36],
            'email'                   => ['type' => 'VARCHAR', 'constraint' => 255],
            'password_hash'           => ['type' => 'VARCHAR', 'constraint' => 255],
            'role'                    => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'researcher'],
            'organization'            => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'purpose'                 => ['type' => 'TEXT', 'null' => true],
            'verified'                => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'approved'                => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'verification_token'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'verification_expires_at' => ['type' => 'DATETIME', 'null' => true],
            'reset_token'             => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reset_expires_at'        => ['type' => 'DATETIME', 'null' => true],
            'last_login_at'           => ['type' => 'DATETIME', 'null' => true],
            'created_at'              => ['type' => 'DATETIME'],
            'updated_at'              => ['type' => 'DATETIME'],
            'deleted_at'              => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('email');
        $this->forge->addKey('role');
        $this->forge->addKey('approved');
        $this->forge->createTable('users', true);

        $this->forge->addField([
            'id'           => ['type' => 'CHAR', 'constraint' => 36],
            'user_id'      => ['type' => 'CHAR', 'constraint' => 36],
            'token_hash'   => ['type' => 'VARCHAR', 'constraint' => 255],
            'expires_at'   => ['type' => 'DATETIME'],
            'revoked'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'revoked_at'   => ['type' => 'DATETIME', 'null' => true],
            'last_used_at' => ['type' => 'DATETIME', 'null' => true],
            'user_agent'   => ['type' => 'TEXT', 'null' => true],
            'ip_address'   => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at'   => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('user_id');
        $this->forge->addKey('token_hash');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('api_tokens', true);

        $this->forge->addField([
            'id'                  => ['type' => 'CHAR', 'constraint' => 36],
            'type'                => ['type' => 'VARCHAR', 'constraint' => 32],
            'anonymized_content'  => ['type' => 'TEXT'],
            'metadata'            => ['type' => 'TEXT', 'null' => true],
            'language'            => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true],
            'category'            => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'status'              => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'processed'],
            'user_agent'          => ['type' => 'TEXT', 'null' => true],
            'submitter_email'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'submitter_nickname'  => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'created_at'          => ['type' => 'DATETIME'],
            'processed_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME'],
            'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('type');
        $this->forge->addKey('status');
        $this->forge->addKey('category');
        $this->forge->addKey('created_at');
        $this->forge->addKey('submitter_nickname');
        $this->forge->createTable('submissions', true);

        $this->forge->addField([
            'id'                      => ['type' => 'INT', 'constraint' => 11],
            'total_submissions'       => ['type' => 'BIGINT', 'default' => 0],
            'submissions_by_type'     => ['type' => 'TEXT', 'null' => true],
            'submissions_by_category' => ['type' => 'TEXT', 'null' => true],
            'submissions_by_status'   => ['type' => 'TEXT', 'null' => true],
            'languages_detected'      => ['type' => 'TEXT', 'null' => true],
            'submissions_by_date'     => ['type' => 'TEXT', 'null' => true],
            'updated_at'              => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('statistics', true);

        $this->db->table('statistics')->insert([
            'id'                => 1,
            'total_submissions' => 0,
            'submissions_by_type' => '{}',
            'submissions_by_category' => '{}',
            'submissions_by_status' => '{}',
            'languages_detected' => '{}',
            'submissions_by_date' => '{}',
            'updated_at'        => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('statistics', true);
        $this->forge->dropTable('submissions', true);
        $this->forge->dropTable('api_tokens', true);
        $this->forge->dropTable('users', true);
    }
}
