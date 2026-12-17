<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialBarcode;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Models\SearchLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * P0 物料检索：条码精确 > 料号精确 > 前缀 > 包含；结果按分值排序。
 * 数据量超过 2 万时再切换 FTS 驱动（T402）。
 */
class MaterialSearchService
{
    public function search(string $keyword, array $filters = [], int $limit = 20): array
    {
        $started = microtime(true);
        $keyword = trim($keyword);

        $payload = [
            'keyword' => $keyword,
            'materials' => [],
            'projects' => [],
            'total' => 0,
            'took_ms' => 0.0,
        ];

        if ($keyword === '') {
            $payload['took_ms'] = round((microtime(true) - $started) * 1000, 1);

            return $payload;
        }

        $exactBarcode = MaterialBarcode::query()->where('value', $keyword)->first();

        if ($exactBarcode) {
            $material = Material::query()
                ->with(['brand', 'category', 'mpns'])
                ->find($exactBarcode->material_id);

            if ($material) {
                $payload['materials'] = [$this->toRow($material, 1000)];
                $payload['total'] = 1;
                $payload['took_ms'] = round((microtime(true) - $started) * 1000, 1);

                return $payload;
            }
        }

        $query = Material::query()
            ->with(['brand', 'category', 'mpns'])
            ->when($filters['lifecycle'] ?? null, fn ($q, $value) => $q->where('lifecycle', $value))
            ->when($filters['brand_id'] ?? null, fn ($q, $value) => $q->where('brand_id', $value));

        if (! empty($filters['category_id'])) {
            $category = MaterialCategory::query()->find($filters['category_id']);

            if ($category) {
                $query->whereHas('category', fn ($q) => $q->where('path', 'like', $category->path.'%'));
            }
        }

        $query->where(function ($w) use ($keyword): void {
            $w->where('part_number', 'like', $keyword.'%')
                ->orWhere('part_number', 'like', '%'.$keyword.'%')
                ->orWhere('name', 'like', '%'.$keyword.'%')
                ->orWhere('spec_text', 'like', '%'.$keyword.'%')
                ->orWhere('package', 'like', '%'.$keyword.'%')
                ->orWhere('search_text', 'like', '%'.$keyword.'%')
                ->orWhereIn('id', MaterialBarcode::query()->select('material_id')->where('value', 'like', '%'.$keyword.'%'));
        });

        $candidates = $query->limit(200)->get();

        $rows = $candidates
            ->map(fn (Material $material): array => $this->toRow($material, $this->score($material, $keyword)))
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->all();

        $payload['materials'] = $rows;
        $payload['total'] = count($rows);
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

    protected function score(Material $material, string $keyword): int
    {
        $partNumber = (string) $material->part_number;
        $score = 200;

        if (strcasecmp($partNumber, $keyword) === 0) {
            $score = 900;
        } elseif (Str::startsWith($partNumber, $keyword)) {
            $score = 500;
        } elseif (Str::startsWith((string) $material->name, $keyword)) {
            $score = 400;
        }

        foreach ($material->mpns as $mpn) {
            if ($mpn->mpn && strcasecmp((string) $mpn->mpn, $keyword) === 0) {
                $score = max($score, 700);
            }
        }

        if ($material->search_text && Str::startsWith((string) $material->search_text, $keyword)) {
            $score += 20;
        }

        if ($material->lifecycle === Material::PRODUCTION) {
            $score += 10;
        }

        return $score;
    }

    protected function toRow(Material $material, int $score): array
    {
        return [
            'id' => $material->id,
            'part_number' => $material->part_number,
            'display_part_number' => $material->display_part_number,
            'name' => $material->name,
            'spec_text' => $material->spec_text,
            'package' => $material->package,
            'category' => $material->category?->name,
            'category_path' => $material->category?->fullName(),
            'brand' => $material->brand?->name,
            'mpn' => $material->mpns->first()?->mpn,
            'lifecycle' => $material->lifecycle,
            'score' => $score,
        ];
    }
}