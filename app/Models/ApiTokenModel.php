<?php

namespace App\Models;

use App\Libraries\Uuid;
use CodeIgniter\Model;

class ApiTokenModel extends Model
{
    protected $table         = 'api_tokens';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'id',
        'user_id',
        'token_hash',
        'expires_at',
        'revoked',
        'revoked_at',
        'last_used_at',
        'user_agent',
        'ip_address',
        'created_at',
    ];

    public function createForLogin(
        string $userId,
        string $rawToken,
        string $expiresAt,
        ?string $userAgent,
        ?string $ipAddress
    ): string {
        $id = Uuid::v4();
        $this->insert([
            'id'           => $id,
            'user_id'      => $userId,
            'token_hash'   => hash('sha256', $rawToken),
            'expires_at'   => $expiresAt,
            'revoked'      => 0,
            'user_agent'   => $userAgent,
            'ip_address'   => $ipAddress,
            'created_at'   => gmdate('Y-m-d H:i:s'),
        ]);

        return $id;
    }

    public function findValidByRawToken(string $rawToken): ?array
    {
        $row = $this->where('token_hash', hash('sha256', $rawToken))
            ->where('revoked', 0)
            ->where('expires_at >', gmdate('Y-m-d H:i:s'))
            ->first();

        return is_array($row) ? $row : null;
    }

    public function touchLastUsed(string $id): void
    {
        $this->update($id, ['last_used_at' => gmdate('Y-m-d H:i:s')]);
    }
}
