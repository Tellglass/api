<?php

namespace App\Filters;

use App\Libraries\CurrentUser;
use App\Libraries\JwtService;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\TellglassApi;

/**
 * Role-aware IP rate limiter (Go RoleBasedRateLimiter + token bucket).
 */
class RateLimitFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        /** @var TellglassApi $config */
        $config = config('TellglassApi');
        $user   = service('currentUser');
        $this->hydrateUserFromBearer($request, $user);

        $limit = $config->rateLimitPublic;
        if ($user->isAuthenticated()) {
            $limit = match ($user->role) {
                'partner', 'admin' => $config->rateLimitPartner,
                'researcher'       => $config->rateLimitResearcher,
                default            => $config->rateLimitPublic,
            };
        }

        $ip  = $this->clientIp($request);
        $key = 'ratelimit_' . sha1($ip . '|' . ($user->role ?? 'public'));

        $cache = cache();
        $now   = microtime(true);
        $state = $cache->get($key);

        if (! is_array($state) || ! isset($state['tokens'], $state['updated'])) {
            $state = ['tokens' => (float) $limit, 'updated' => $now];
        }

        $elapsed = max(0.0, $now - (float) $state['updated']);
        $refill  = ($limit / 60.0) * $elapsed;
        $tokens  = min((float) $limit, (float) $state['tokens'] + $refill);

        $ctx = service('apiRequestContext');
        $ctx->rateLimitLimit = $limit;

        if ($tokens < 1.0) {
            $ctx->rateLimitRemaining = 0;
            $response = service('response');
            $response->setHeader('X-RateLimit-Limit', (string) $limit);
            $response->setHeader('X-RateLimit-Remaining', '0');
            $response->setHeader('Retry-After', '60');

            return $response->setStatusCode(429)->setJSON([
                'error'   => 'Too Many Requests',
                'message' => 'Rate limit exceeded. Please try again later.',
            ]);
        }

        $tokens -= 1.0;
        $cache->save($key, ['tokens' => $tokens, 'updated' => $now], 120);
        $ctx->rateLimitRemaining = (int) floor($tokens);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $ctx = service('apiRequestContext');
        if ($ctx->rateLimitLimit !== null) {
            $response->setHeader('X-RateLimit-Limit', (string) $ctx->rateLimitLimit);
            $response->setHeader('X-RateLimit-Remaining', (string) ($ctx->rateLimitRemaining ?? 0));
        }

        return $response;
    }

    private function hydrateUserFromBearer(RequestInterface $request, CurrentUser $user): void
    {
        if ($user->isAuthenticated()) {
            return;
        }

        $header = $request->getHeaderLine('Authorization');
        if ($header === '' || ! str_starts_with($header, 'Bearer ')) {
            return;
        }

        $token = trim(substr($header, 7));
        try {
            $claims = (new JwtService())->decode($token);
            $user->fill($claims, $token);
        } catch (\Throwable $e) {
            // JwtAuthFilter will reject later if required.
        }
    }

    private function clientIp(RequestInterface $request): string
    {
        $forwarded = $request->getHeaderLine('X-Forwarded-For');
        if ($forwarded !== '') {
            $parts = explode(',', $forwarded);

            return trim($parts[0]);
        }

        $realIp = $request->getHeaderLine('X-Real-IP');
        if ($realIp !== '') {
            return trim($realIp);
        }

        return $request->getIPAddress() ?: '0.0.0.0';
    }
}
