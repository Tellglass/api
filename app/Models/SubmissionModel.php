<?php

namespace App\Models;

use CodeIgniter\Model;

class SubmissionModel extends Model
{
    protected $table         = 'submissions';
    protected $primaryKey    = 'id';
    protected $useAutoIncrement = false;
    protected $returnType    = 'array';
    protected $useSoftDeletes = true;
    protected $allowedFields = [
        'id', 'type', 'anonymized_content', 'metadata', 'language', 'category',
        'status', 'user_agent', 'submitter_email', 'submitter_nickname',
        'created_at', 'processed_at', 'updated_at',
    ];
    protected $useTimestamps = false;

    public function formatRow(array $row): array
    {
        $metadata = [];
        if (! empty($row['metadata'])) {
            $decoded = json_decode((string) $row['metadata'], true);
            $metadata = is_array($decoded) ? $decoded : [];
        }

        return [
            'id'                  => $row['id'],
            'type'                => $row['type'],
            'anonymized_content'  => $row['anonymized_content'] ?? null,
            'metadata'            => $metadata,
            'language'            => $row['language'] ?? null,
            'category'            => $row['category'] ?? null,
            'status'              => $row['status'],
            'submitter_email'     => $row['submitter_email'] ?? null,
            'submitter_nickname'  => $row['submitter_nickname'] ?? null,
            'created_at'          => $this->toIso($row['created_at'] ?? null),
            'processed_at'        => $this->toIso($row['processed_at'] ?? null),
        ];
    }

    private function toIso(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return gmdate('c', strtotime($value . ' UTC') ?: time());
    }
}
