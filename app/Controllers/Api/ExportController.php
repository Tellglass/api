<?php

namespace App\Controllers\Api;

use App\Models\SubmissionModel;
use CodeIgniter\HTTP\ResponseInterface;

class ExportController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        $format = strtolower((string) ($this->request->getGet('format') ?? 'json'));
        if (! in_array($format, ['json', 'csv', 'jsonl'], true)) {
            return $this->jsonError(400, 'Invalid format. Supported formats: json, csv, jsonl');
        }

        $page     = max(1, (int) ($this->request->getGet('page') ?? 1));
        $pageSize = (int) ($this->request->getGet('page_size') ?? 100);
        if ($pageSize < 1 || $pageSize > 1000) {
            $pageSize = 100;
        }

        $builder = db_connect()->table('submissions')
            ->select('id, type, anonymized_content, language, category, status, metadata, created_at')
            ->where('deleted_at', null)
            ->where('status', 'processed');

        $type = $this->request->getGet('type');
        if ($type) {
            $builder->where('type', $type);
        }
        $category = $this->request->getGet('category');
        if ($category) {
            $builder->where('category', $category);
        }
        $start = $this->request->getGet('start_date');
        if ($start) {
            $ts = strtotime($start);
            if ($ts === false) {
                return $this->jsonError(400, 'Invalid start_date format. Use RFC3339.');
            }
            $builder->where('created_at >=', gmdate('Y-m-d H:i:s', $ts));
        }
        $end = $this->request->getGet('end_date');
        if ($end) {
            $ts = strtotime($end);
            if ($ts === false) {
                return $this->jsonError(400, 'Invalid end_date format. Use RFC3339.');
            }
            $builder->where('created_at <=', gmdate('Y-m-d H:i:s', $ts));
        }

        $rows = $builder->orderBy('created_at', 'DESC')
            ->limit($pageSize, ($page - 1) * $pageSize)
            ->get()
            ->getResultArray();

        $model = model(SubmissionModel::class);
        $formatted = array_map(static fn (array $r) => $model->formatRow($r), $rows);

        if ($format === 'json') {
            return $this->jsonOk([
                'submissions' => $formatted,
                'page'        => $page,
                'page_size'   => $pageSize,
            ]);
        }

        if ($format === 'jsonl') {
            $lines = array_map(static fn (array $r) => json_encode($r), $formatted);

            return $this->response
                ->setHeader('Content-Type', 'application/x-ndjson')
                ->setBody(implode("\n", $lines) . (count($lines) ? "\n" : ''));
        }

        $csv = "id,type,language,category,status,created_at,anonymized_content\n";
        foreach ($formatted as $r) {
            $csv .= sprintf(
                "%s,%s,%s,%s,%s,%s,%s\n",
                $this->csv($r['id'] ?? ''),
                $this->csv($r['type'] ?? ''),
                $this->csv($r['language'] ?? ''),
                $this->csv($r['category'] ?? ''),
                $this->csv($r['status'] ?? ''),
                $this->csv($r['created_at'] ?? ''),
                $this->csv($r['anonymized_content'] ?? '')
            );
        }

        return $this->response
            ->setHeader('Content-Type', 'text/csv')
            ->setHeader('Content-Disposition', 'attachment; filename="tellglass-export.csv"')
            ->setBody($csv);
    }

    private function csv(string $value): string
    {
        return '"' . str_replace('"', '""', $value) . '"';
    }
}
