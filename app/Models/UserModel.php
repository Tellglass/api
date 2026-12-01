<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = true;
    protected $allowedFields    = [
        'id', 'email', 'password_hash', 'role', 'organization', 'purpose',
        'verified', 'approved', 'verification_token', 'verification_expires_at',
        'reset_token', 'reset_expires_at', 'last_login_at', 'created_at', 'updated_at',
    ];
    protected $useTimestamps = false;

    public function formatUser(array $user): array
    {
        return [
            'id'           => $user['id'],
            'email'        => $user['email'],
            'role'         => $user['role'],
            'organization' => $user['organization'] ?? null,
            'verified'     => (bool) $user['verified'],
            'approved'     => (bool) $user['approved'],
            'created_at'   => gmdate('c', strtotime(($user['created_at'] ?? 'now') . ' UTC') ?: time()),
        ];
    }
}
