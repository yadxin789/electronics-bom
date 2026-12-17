<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\SearchLog;
use Illuminate\Support\Facades\Auth;

/**
 * 全局搜索入口（页面 / 命令面板共用）：物料委托 SearchService，附工程结果与搜索日志。
 */
class MaterialSearchService
{
    public function __construct(protected SearchService $search)
    {
    }

    public function search(string $keyword, array $filters = [], int $limit = 20): array
    {
        $started = microtime(true);
        $keyword = trim($keyword);

        $materials = $this->search->searchMaterials($keyword, $filters, $limit);

        $payload = [
            'keyword' => $keyword,
            'materials' => $materials['materials'],
            'projects' => [],
            'total' => $materials['total'],
            'took_ms' => $materials['took_ms'],
            'driver' => $materials['driver'],
        ];

        if ($keyword === '') {
            return $payload;
        }

        $payload['projects'] = BomProject::query()
            ->where(fn ($q) => $q->where('name', 'like', '%'.$keyword.'%')->orWhere('version', 'like', '%'.$keyword.'%'))
            ->latest()
            ->limit(5)
            ->get(['id', 'name', 'version', 'status'])
            ->map(fn (BomProject $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'version' => $project->version,
                'status' => $project->status,
            ])
            ->all();

        $payload['took_ms'] = round((microtime(true) - $started) * 1000, 1);

        return $payload;
    }

    public function log(string $keyword): void
    {
        $keyword = trim($keyword);

        if (mb_strlen($keyword) < 2) {
            return;
        }

        $log = SearchLog::query()->firstOrCreate([
            'user_id' => Auth::id(),
            'keyword' => mb_substr($keyword, 0, 191),
            'scope' => 'materials',
        ]);

        $log->increment('hits');
    }

    /**
     * @return array<int, string>
     */
    public function recent(int $limit = 10): array
    {
        return SearchLog::query()
            ->where('user_id', Auth::id())
            ->latest()
            ->limit(50)
            ->pluck('keyword')
            ->unique()
            ->take($limit)
            ->values()
            ->all();
    }
}