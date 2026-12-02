<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * CORS aligned with Go middleware.CORS (plus rate-limit expose headers).
 */
class ApiCorsFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response = service('response');
            $this->applyHeaders($request, $response);

            return $response->setStatusCode(204);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $this->applyHeaders($request, $response);

        return $response;
    }

    private function applyHeaders(RequestInterface $request, ResponseInterface $response): void
    {
        $configured = (string) env('CORS_ALLOWED_ORIGINS', env('ALLOWED_ORIGINS', '*'));
        $origins    = array_values(array_filter(array_map('trim', explode(',', $configured))));
        $requestOrigin = $request->getHeaderLine('Origin');

        if ($origins === [] || in_array('*', $origins, true)) {
            $response->setHeader('Access-Control-Allow-Origin', '*');
        } elseif ($requestOrigin !== '' && in_array($requestOrigin, $origins, true)) {
            $response->setHeader('Access-Control-Allow-Origin', $requestOrigin);
            $response->setHeader('Vary', 'Origin');
            $response->setHeader('Access-Control-Allow-Credentials', 'true');
        } elseif ($origins !== []) {
            $response->setHeader('Access-Control-Allow-Origin', $origins[0]);
            $response->setHeader('Vary', 'Origin');
        }

        $response->setHeader(
            'Access-Control-Allow-Headers',
            'Accept, Authorization, Content-Type, X-CSRF-Token, X-Request-ID'
        );
        $response->setHeader(
            'Access-Control-Allow-Methods',
            'GET, POST, PUT, PATCH, DELETE, OPTIONS'
        );
        $response->setHeader(
            'Access-Control-Expose-Headers',
            'Link, X-RateLimit-Limit, X-RateLimit-Remaining, X-Request-ID'
        );
        $response->setHeader('Access-Control-Max-Age', '300');
    }
}
