<?php

namespace App\Libraries;

/**
 * Request-scoped auth claims populated by JwtAuthFilter / RateLimitFilter.
 */
class CurrentUser
{
    public ?string $id = null;
    public ?string $email = null;
    public ?string $role = null;
    public ?string $token = null;

    public function clear(): void
    {
        $this->id    = null;
        $this->email = null;
        $this->role  = null;
        $this->token = null;
    }

    /**
     * @param array<string, mixed> $claims
     */
    public function fill(array $claims, ?string $token = null): void
    {
        $this->id    = isset($claims['user_id']) ? (string) $claims['user_id'] : null;
        $this->email = isset($claims['email']) ? (string) $claims['email'] : null;
        $this->role  = isset($claims['role']) ? (string) $claims['role'] : null;
        $this->token = $token;
    }

    public function isAuthenticated(): bool
    {
        return $this->id !== null && $this->role !== null;
    }
}
