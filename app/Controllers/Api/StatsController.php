<?php

namespace App\Controllers\Api;

use App\Models\StatisticsModel;
use CodeIgniter\HTTP\ResponseInterface;

class StatsController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $stats = model(StatisticsModel::class)->getCached();

        return $this->jsonOk([
            'statistics' => $stats,
            'message'    => 'Dataset statistics retrieved successfully',
        ]);
    }

    public function refresh(): ResponseInterface
    {
        $stats = model(StatisticsModel::class)->refreshFromSubmissions();

        return $this->jsonOk([
            'statistics' => $stats,
            'message'    => 'Dataset statistics refreshed successfully',
        ]);
    }
}
