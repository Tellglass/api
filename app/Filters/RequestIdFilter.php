<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RequestIdFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // Reset request-scoped services (spark serve reuses the process).
        service('currentUser')->clear();
        $ctx = service('apiRequestContext');
        $ctx->reset();

        $existing = $request->getHeaderLine('X-Request-ID');
        $ctx->requestId = $existing !== '' ? $existing : bin2hex(random_bytes(16));
        service('response')->setHeader('X-Request-ID', $ctx->requestId);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $id = service('apiRequestContext')->requestId;
        if (is_string($id) && $id !== '') {
            $response->setHeader('X-Request-ID', $id);
        }

        return $response;
    }
}
