<?php

namespace App\Filters;

use App\Libraries\JwtService;
use App\Models\ApiTokenModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class JwtAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $header = $request->getHeaderLine('Authorization');
        if ($header === '' || ! str_starts_with($header, 'Bearer ')) {
            return $this->deny(401, 'Missing authorization header');
        }

        $token = trim(substr($header, 7));
        try {
            $claims = (new JwtService())->decode($token);
        } catch (\Throwable $e) {
            return $this->deny(401, 'Invalid or expired token');
        }

        if (empty($claims['user_id']) || empty($claims['role'])) {
            return $this->deny(401, 'Invalid token claims');
        }

        // If a matching api_tokens row exists and is revoked/expired, reject.
        // Tokens issued before this tracking still validate via JWT signature alone.
        $tokenModel = model(ApiTokenModel::class);
        $stored     = $tokenModel->where('token_hash', hash('sha256', $token))->first();
        if (is_array($stored)) {
            if ((int) ($stored['revoked'] ?? 0) === 1) {
                return $this->deny(401, 'Token has been revoked');
            }
            if (! empty($stored['expires_at']) && strtotime($stored['expires_at'] . ' UTC') < time()) {
                return $this->deny(401, 'Invalid or expired token');
            }
            $tokenModel->touchLastUsed((string) $stored['id']);
        }

        if ($arguments !== null && $arguments !== []) {
            $role = (string) $claims['role'];
            if (! in_array($role, $arguments, true)) {
                return $this->deny(403, 'Insufficient permissions');
            }
        }

        service('currentUser')->fill($claims, $token);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return null;
    }

    private function deny(int $status, string $message): ResponseInterface
    {
        $response = service('response');

        return $response->setStatusCode($status)->setJSON([
            'error'   => $status === 401 ? 'Unauthorized' : 'Forbidden',
            'message' => $message,
        ]);
    }
}
