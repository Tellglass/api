<?php

namespace App\Libraries;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use RuntimeException;

class JwtService
{
    private string $secret;
    private int $ttlSeconds;

    public function __construct(?string $secret = null, ?int $ttlSeconds = null)
    {
        $config = config('TellglassApi');
        $this->secret     = $secret ?? (string) env('JWT_SECRET', env('encryption.key', 'tellglass-dev-secret-change-me'));
        $this->ttlSeconds = $ttlSeconds ?? (int) ($config->jwtTtl ?? 604800);
    }

    /**
     * @param array{user_id: string, email: string, role: string} $claims
     * @return array{token: string, expires_at: string}
     */
    public function issue(array $claims): array
    {
        $expiresAt = time() + $this->ttlSeconds;
        $payload   = [
            'user_id' => $claims['user_id'],
            'email'   => $claims['email'],
            'role'    => $claims['role'],
            'iat'     => time(),
            'exp'     => $expiresAt,
        ];

        return [
            'token'      => JWT::encode($payload, $this->secret, 'HS256'),
            'expires_at' => gmdate('c', $expiresAt),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function decode(string $token): array
    {
        try {
            $decoded = JWT::decode($token, new Key($this->secret, 'HS256'));

            return (array) $decoded;
        } catch (\Throwable $e) {
            throw new RuntimeException('Invalid or expired token', 0, $e);
        }
    }
}
