<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

class HealthController extends BaseApiController
{
    /**
     * Go parity: GET /health → {"status":"ok"}
     */
    public function health(): ResponseInterface
    {
        return $this->jsonOk(['status' => 'ok']);
    }

    /**
     * Worker alias: GET /api/v1/health → {"status":"healthy"}
     * (email-worker accepts healthy|degraded)
     */
    public function healthV1(): ResponseInterface
    {
        return $this->jsonOk(['status' => 'healthy']);
    }

    /**
     * Go parity for success/failure shapes.
     */
    public function ready(): ResponseInterface
    {
        try {
            $db = db_connect();
            $db->query('SELECT 1');

            return $this->jsonOk(['status' => 'ready']);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(503)->setJSON([
                'status' => 'not ready',
                'error'  => 'database unavailable',
            ]);
        }
    }
}
