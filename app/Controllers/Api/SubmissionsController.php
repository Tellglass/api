<?php

namespace App\Controllers\Api;

use App\Libraries\Anonymizer;
use App\Libraries\Processor;
use App\Libraries\Uuid;
use App\Models\StatisticsModel;
use App\Models\SubmissionModel;
use CodeIgniter\HTTP\ResponseInterface;

class SubmissionsController extends BaseApiController
{
    private const ALLOWED_TYPES = [
        'email', 'sms', 'whatsapp', 'telegram', 'signal', 'social_media', 'other',
    ];

    public function create(): ResponseInterface
    {
        $body = $this->jsonBody();
        $result = $this->processOne($body);
        if ($result instanceof ResponseInterface) {
            return $result;
        }

        model(StatisticsModel::class)->refreshFromSubmissions();

        return $this->jsonOk($result, 201);
    }

    public function bulk(): ResponseInterface
    {
        $body = $this->jsonBody();
        $items = $body['submissions'] ?? null;
        if (! is_array($items) || $items === []) {
            return $this->jsonError(400, 'submissions must be a non-empty array');
        }
        if (count($items) > 100) {
            return $this->jsonError(400, 'Maximum 100 submissions per bulk request');
        }

        $created = [];
        $errors  = [];
        foreach ($items as $i => $item) {
            if (! is_array($item)) {
                $errors[] = ['index' => $i, 'message' => 'Invalid submission object'];
                continue;
            }
            $result = $this->processOne($item);
            if ($result instanceof ResponseInterface) {
                $payload = json_decode($result->getBody(), true);
                $errors[] = ['index' => $i, 'message' => $payload['message'] ?? 'Failed'];
                continue;
            }
            $created[] = $result;
        }

        model(StatisticsModel::class)->refreshFromSubmissions();

        return $this->jsonOk([
            'created' => count($created),
            'failed'  => count($errors),
            'submissions' => $created,
            'errors'  => $errors,
        ], 201);
    }

    public function index(): ResponseInterface
    {
        $page     = max(1, (int) ($this->request->getGet('page') ?? 1));
        $pageSize = (int) ($this->request->getGet('page_size') ?? 20);
        if ($pageSize < 1 || $pageSize > 100) {
            $pageSize = 20;
        }

        $model = model(SubmissionModel::class);
        $total = $model->where('deleted_at', null)->countAllResults(false);
        $rows  = $model->orderBy('created_at', 'DESC')
            ->findAll($pageSize, ($page - 1) * $pageSize);

        $submissions = array_map(static fn (array $r) => $model->formatRow($r), $rows);

        return $this->jsonOk([
            'submissions' => $submissions,
            'total'       => $total,
            'page'        => $page,
            'page_size'   => $pageSize,
            'total_pages' => (int) ceil($total / max(1, $pageSize)),
        ]);
    }

    public function show(string $id): ResponseInterface
    {
        $model = model(SubmissionModel::class);
        $row   = $model->find($id);
        if ($row === null) {
            return $this->jsonError(404, 'Submission not found');
        }

        return $this->jsonOk($model->formatRow($row));
    }

    public function leaderboard(): ResponseInterface
    {
        $db    = db_connect();
        $table = $db->prefixTable('submissions');
        $rows  = $db->query(
            "SELECT submitter_nickname AS nickname, COUNT(*) AS submission_count
             FROM {$table}
             WHERE deleted_at IS NULL AND submitter_nickname IS NOT NULL AND submitter_nickname != ''
             GROUP BY submitter_nickname
             ORDER BY submission_count DESC
             LIMIT 50"
        )->getResultArray();

        $leaderboard = array_map(static fn (array $r) => [
            'nickname'         => $r['nickname'],
            'submission_count' => (int) $r['submission_count'],
        ], $rows);

        return $this->jsonOk([
            'leaderboard' => $leaderboard,
            'updated_at'  => gmdate('c'),
        ]);
    }

    /**
     * @return array<string, mixed>|ResponseInterface
     */
    private function processOne(array $body): array|ResponseInterface
    {
        $type = (string) ($body['type'] ?? '');
        if (! in_array($type, self::ALLOWED_TYPES, true)) {
            return $this->jsonError(400, 'Invalid submission type');
        }

        $content = (string) ($body['content'] ?? '');
        if (mb_strlen($content) < 10) {
            return $this->jsonError(400, 'Content must be at least 10 characters');
        }

        $email = trim((string) ($body['submitter_email'] ?? ''));
        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->jsonError(400, 'Invalid submitter_email');
        }

        $nickname = trim((string) ($body['submitter_nickname'] ?? ''));
        if ($nickname !== '' && (mb_strlen($nickname) < 2 || mb_strlen($nickname) > 50)) {
            return $this->jsonError(400, 'Nickname must be between 2 and 50 characters');
        }

        $sanitized = trim(strip_tags($content));
        $anonymizer = new Anonymizer();
        $processor  = new Processor();

        $urls = $anonymizer->extractUrls($sanitized);
        $anonymized = $anonymizer->anonymize($sanitized);
        $processed = $processor->process($anonymized, $urls);

        $metadata = is_array($body['metadata'] ?? null) ? $body['metadata'] : [];
        $metadata['urls'] = $urls;

        $now = gmdate('Y-m-d H:i:s');
        $id  = Uuid::v4();

        $row = [
            'id'                 => $id,
            'type'               => $type,
            'anonymized_content' => $anonymized,
            'metadata'           => json_encode($metadata),
            'language'           => $processed['language'],
            'category'           => $processed['category'],
            'status'             => 'processed',
            'user_agent'         => $this->request->getUserAgent()->getAgentString(),
            'submitter_email'    => $email !== '' ? $email : null,
            'submitter_nickname' => $nickname !== '' ? $nickname : null,
            'created_at'         => $now,
            'processed_at'       => $now,
            'updated_at'         => $now,
        ];

        model(SubmissionModel::class)->insert($row);

        return model(SubmissionModel::class)->formatRow($row);
    }
}
