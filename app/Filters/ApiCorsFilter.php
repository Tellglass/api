<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ApiCorsFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            $response = service('response');
            $this->applyHeaders($response);

            return $response->setStatusCode(204);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $this->applyHeaders($response);

        return $response;
    }

    private function applyHeaders(ResponseInterface $response): void
    {
        $origins = env('CORS_ALLOWED_ORIGINS', '*');
        $response->setHeader('Access-Control-Allow-Origin', $origins);
        $response->setHeader('Access-Control-Allow-Headers', 'Authorization, Content-Type, Accept, X-Request-ID');
        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS');
        $response->setHeader('Access-Control-Max-Age', '86400');
    }
}
