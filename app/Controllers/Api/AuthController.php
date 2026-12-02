<?php

namespace App\Controllers\Api;

use App\Libraries\JwtService;
use App\Libraries\Uuid;
use App\Models\ApiTokenModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseApiController
{
    public function register(): ResponseInterface
    {
        $body = $this->jsonBody();

        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');
        $organization = trim((string) ($body['organization'] ?? ''));
        $purpose = trim((string) ($body['purpose'] ?? ''));
        $role = strtolower(trim((string) ($body['role'] ?? 'researcher')));

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->jsonError(400, 'Valid email is required');
        }
        if (strlen($password) < 8) {
            return $this->jsonError(400, 'Password must be at least 8 characters');
        }
        if (mb_strlen($organization) < 2) {
            return $this->jsonError(400, 'Organization is required');
        }
        if (mb_strlen($purpose) < 20) {
            return $this->jsonError(400, 'Purpose must be at least 20 characters');
        }
        if ($role !== '' && $role !== 'researcher') {
            return $this->jsonError(400, 'Public registration may only create a researcher account');
        }

        $users = model(UserModel::class);
        if ($users->where('email', $email)->first() !== null) {
            return $this->jsonError(409, 'Email already registered');
        }

        $now = gmdate('Y-m-d H:i:s');
        $token = bin2hex(random_bytes(32));
        $id = Uuid::v4();

        $users->insert([
            'id'                      => $id,
            'email'                   => $email,
            'password_hash'           => password_hash($password, PASSWORD_BCRYPT),
            'role'                    => 'researcher',
            'organization'            => $organization,
            'purpose'                 => $purpose,
            'verified'                => 0,
            'approved'                => 0,
            'verification_token'      => hash('sha256', $token),
            'verification_expires_at' => gmdate('Y-m-d H:i:s', time() + 86400),
            'created_at'              => $now,
            'updated_at'              => $now,
        ]);

        // Do not log verification tokens.
        $user = $users->find($id);

        return $this->jsonOk($users->formatUser($user), 201);
    }

    public function login(): ResponseInterface
    {
        $body = $this->jsonBody();
        $email = strtolower(trim((string) ($body['email'] ?? '')));
        $password = (string) ($body['password'] ?? '');

        $users = model(UserModel::class);
        $user  = $users->where('email', $email)->first();
        if ($user === null || ! password_verify($password, $user['password_hash'])) {
            return $this->jsonError(401, 'Invalid email or password');
        }

        if (! (bool) $user['verified']) {
            return $this->jsonError(403, 'Email not verified. Please check your email for verification link.');
        }

        // Require approval for every role.
        if (! (bool) $user['approved']) {
            return $this->jsonError(403, 'Account pending approval. You will be notified when approved.');
        }

        $jwt = new JwtService();
        $issued = $jwt->issue([
            'user_id' => $user['id'],
            'email'   => $user['email'],
            'role'    => $user['role'],
        ]);

        $users->update($user['id'], [
            'last_login_at' => gmdate('Y-m-d H:i:s'),
            'updated_at'    => gmdate('Y-m-d H:i:s'),
        ]);

        // Persist token hash (Go sqlc CreateAPIToken; unused by Go HTTP handlers).
        $expiresAt = gmdate('Y-m-d H:i:s', strtotime($issued['expires_at']) ?: (time() + 604800));
        model(ApiTokenModel::class)->createForLogin(
            (string) $user['id'],
            $issued['token'],
            $expiresAt,
            $this->request->getUserAgent()->getAgentString() ?: null,
            $this->request->getIPAddress() ?: null
        );

        return $this->jsonOk([
            'token'      => $issued['token'],
            'expires_at' => $issued['expires_at'],
            'user'       => $users->formatUser($user),
        ]);
    }
}
