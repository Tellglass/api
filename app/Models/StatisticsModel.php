<?php

namespace App\Models;

use CodeIgniter\Model;

class StatisticsModel extends Model
{
    protected $table         = 'statistics';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $allowedFields = [
        'id', 'total_submissions', 'submissions_by_type', 'submissions_by_category',
        'submissions_by_status', 'languages_detected', 'submissions_by_date', 'updated_at',
    ];
    protected $useTimestamps = false;

    public function getCached(): array
    {
        $row = $this->find(1);
        if ($row === null) {
            return $this->emptyStats();
        }

        return [
            'total_submissions'       => (int) $row['total_submissions'],
            'submissions_by_type'     => $this->decodeMap($row['submissions_by_type'] ?? '{}'),
            'submissions_by_category' => $this->decodeMap($row['submissions_by_category'] ?? '{}'),
            'submissions_by_status'   => $this->decodeMap($row['submissions_by_status'] ?? '{}'),
            'languages_detected'      => $this->decodeMap($row['languages_detected'] ?? '{}'),
            'submissions_by_date'     => $this->decodeMap($row['submissions_by_date'] ?? '{}'),
            'updated_at'              => gmdate('c', strtotime(($row['updated_at'] ?? 'now') . ' UTC') ?: time()),
        ];
    }

    public function refreshFromSubmissions(): array
    {
        $db = $this->db;

        $total = (int) $db->table('submissions')->where('deleted_at', null)->countAllResults();

        $byType = $this->groupCount('type');
        $byCategory = $this->groupCount('category', 'uncategorized');
        $byStatus = $this->groupCount('status');
        $byLang = $this->groupCount('language', 'unknown');

        $byDate = [];
        $since = gmdate('Y-m-d H:i:s', strtotime('-30 days'));
        $table = $db->prefixTable('submissions');
        $rows = $db->query(
            "SELECT DATE(created_at) AS d, COUNT(*) AS c FROM {$table} WHERE deleted_at IS NULL AND created_at >= ? GROUP BY DATE(created_at)",
            [$since]
        )->getResultArray();
        foreach ($rows as $r) {
            $byDate[(string) $r['d']] = (int) $r['c'];
        }

        $payload = [
            'total_submissions'       => $total,
            'submissions_by_type'     => json_encode($byType),
            'submissions_by_category' => json_encode($byCategory),
            'submissions_by_status'   => json_encode($byStatus),
            'languages_detected'      => json_encode($byLang),
            'submissions_by_date'     => json_encode($byDate),
            'updated_at'              => gmdate('Y-m-d H:i:s'),
        ];

        if ($this->find(1) === null) {
            $payload['id'] = 1;
            $this->insert($payload);
        } else {
            $this->update(1, $payload);
        }

        return $this->getCached();
    }

    /**
     * @return array<string, int>
     */
    private function groupCount(string $column, string $nullLabel = 'unknown'): array
    {
        $table = $this->db->prefixTable('submissions');
        $rows = $this->db->query(
            "SELECT COALESCE({$column}, ?) AS k, COUNT(*) AS c FROM {$table} WHERE deleted_at IS NULL GROUP BY COALESCE({$column}, ?)",
            [$nullLabel, $nullLabel]
        )->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $out[(string) $r['k']] = (int) $r['c'];
        }

        return $out;
    }

    /**
     * @return array<string, int>
     */
    private function decodeMap(?string $json): array
    {
        $decoded = json_decode($json ?: '{}', true);
        if (! is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $k => $v) {
            $out[(string) $k] = (int) $v;
        }

        return $out;
    }

    private function emptyStats(): array
    {
        return [
            'total_submissions'       => 0,
            'submissions_by_type'     => [],
            'submissions_by_category' => [],
            'submissions_by_status'   => [],
            'languages_detected'      => [],
            'submissions_by_date'     => [],
            'updated_at'              => gmdate('c'),
        ];
    }
}
