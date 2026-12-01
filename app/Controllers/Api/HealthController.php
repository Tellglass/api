<?php

namespace App\Controllers\Api;

use CodeIgniter\HTTP\ResponseInterface;

class HealthController extends BaseApiController
{
    public function health(): ResponseInterface
    {
        return $this->jsonOk(['status' => 'healthy']);
    }

    public function ready(): ResponseInterface
    {
        try {
            $db = db_connect();
            $db->query('SELECT 1');

            return $this->jsonOk(['status' => 'ready']);
        } catch (\Throwable $e) {
            return $this->jsonError(503, 'Database unavailable');
        }
    }
}
