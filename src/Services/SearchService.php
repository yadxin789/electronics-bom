<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Contracts\SearchDriver;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialBarcode;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Models\MaterialView;
use ElectronicsBom\Search\FtsSearchDriver;
use ElectronicsBom\Search\LikeSearchDriver;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * 搜索编排：选驱动 → 取候选 → 叠加业务权重（精确/前缀/MPN/生命周期/最近访问）。
 */
class SearchService
{
    public function __construct(
        protected LikeSearchDriver $like,
        protected FtsSearchDriver $fts
    ) {
    }

    public function driver(): SearchDriver
    {
        $configured = (string) config('electronics-bom.search.driver', 'auto');

        return match ($configured) {
            'like' => $this->like,
            'fts' => $this->fts->available() ? $this->fts : $this->like,
            'auto' => $this->fts->available() ? $this->fts : $this->like,
            default => throw new InvalidArgumentException("未知搜索驱动：{$configured}"),
        };
    }

    /**
     * @return array{materials: array<int,array>, total:int, took_ms:float, driver:string}
     */
    public function searchMaterials(string $keyword, array $filters = [], int $limit = 20): array
    {
        $started = microtime(true);
        $keyword = trim($keyword);

        $payload = ['materials' => [], 'total' => 0, 'took_ms' => 0.0, 'driver' => $this->driver()->name()];

        if ($keyword === '') {
            return $payload;
        }

        // 1) 条码精确命中：直接返回，权重最高
        $barcode = MaterialBarcode::query()->where('value', $keyword)->first();
        if ($barcode) {
            $material = Material::query()
                ->with(['brand', 'category', 'mpns'])
                ->when($filters['lifecycle'] ?? null, fn ($q, $value) => $q->where('lifecycle', $value))
                ->find($barcode->material_id);

            if ($material) {
                $payload['materials'] = [$this->toRow($material, 1000.0)];
                $payload['total'] = 1;
                $payload['took_ms'] = round((microtime(true) - $started) * 1000, 1);

                return $payload;
            }
        }

        // 2) 驱动取候选；FTS 遇到短词或空结果时回落 LIKE
        $driver = $this->driver();
        $scores = $driver->candidateScores($keyword, 300);

        if ($scores === [] && $driver->name() !== 'like') {
            $scores = $this->like->candidateScores($keyword, 300);
            $payload['driver'] = 'like';
        }

        if ($scores === []) {
            $payload['took_ms'] = round((microtime(true) - $started) * 1000, 1);

            return $payload;
        }

        $query = Material::query()
            ->with(['brand', 'category', 'mpns'])
            ->whereIn('id', array_keys($scores))
            ->when($filters['lifecycle'] ?? null, fn ($q, $value) => $q->where('lifecycle', $value))
            ->when($filters['brand_id'] ?? null, fn ($q, $value) => $q->where('brand_id', $value));

        if (! empty($filters['category_id'])) {
            $category = MaterialCategory::query()->find($filters['category_id']);

            if ($category) {
                $query->whereHas('category', fn ($q) => $q->where('path', 'like', $category->path.'%'));
            }
        }

        $materials = $query->get();
        $recent = $this->recentViewWeights($materials->pluck('id')->all());

        $rows = $materials
            ->map(function (Material $material) use ($scores, $keyword, $recent): array {
                $score = (float) ($scores[$material->id] ?? 0) + $this->weight($material, $keyword) + ($recent[$material->id] ?? 0);

                return $this->toRow($material, $score);
            })
            ->sortByDesc('score')
            ->take($limit)
            ->values()
            ->all();

        $payload['materials'] = $rows;
        $payload['total'] = count($rows);
        $payload['took_ms'] = round((microtime(true) - $started) * 1000, 1);

        return $payload;
    }

    /** 业务权重：料号/MPN/名称前缀/生命周期。 */
    public function weight(Material $material, string $keyword): float
    {
        $score = 0.0;
        $partNumber = (string) $material->part_number;

        if (strcasecmp($partNumber, $keyword) === 0) {
            $score += (float) config('electronics-bom.search.weights.exact_part_number', 900);
        } elseif (Str::startsWith($partNumber, $keyword)) {
            $score += (float) config('electronics-bom.search.weights.prefix_part_number', 500);
        }

        if (Str::startsWith((string) $material->name, $keyword)) {
            $score += (float) config('electronics-bom.search.weights.prefix_name', 400);
        }

        foreach ($material->mpns as $mpn) {
            if ($mpn->mpn && strcasecmp((string) $mpn->mpn, $keyword) === 0) {
                $score += (float) config('electronics-bom.search.weights.exact_mpn', 700);
                break;
            }
        }

        if ($material->lifecycle === Material::PRODUCTION) {
            $score += (float) config('electronics-bom.search.weights.production', 10);
        }

        return $score;
    }

    /**
     * 最近访问加权：近 30 天被看过的物料，按次数加成（封顶 5 次）。
     *
     * @param  array<int,int>  $materialIds
     * @return array<int,float>
     */
    public function recentViewWeights(array $materialIds): array
    {
        if ($materialIds === []) {
            return [];
        }

        $days = (int) config('electronics-bom.search.recent_days', 30);

        $rows = MaterialView::query()
            ->whereIn('material_id', $materialIds)
            ->where('viewed_at', '>=', now()->subDays($days))
            ->get(['material_id', 'views']);

        $weights = [];

        foreach ($rows as $row) {
            $weights[(int) $row->material_id] = min((int) $row->views, 5) * (float) config('electronics-bom.search.weights.recent_view', 8);
        }

        return $weights;
    }

    /** 记录一次物料查看（供加权与“最近访问”使用）。 */
    public function recordView(int $materialId, ?int $userId = null): void
    {
        $userId = $userId ?? Auth::id();

        $view = MaterialView::query()->firstOrNew(['material_id' => $materialId, 'user_id' => $userId]);
        $view->views = (int) ($view->views ?? 0) + 1;
        $view->viewed_at = now();
        $view->save();
    }

    /** @return array<int,array{id:int,part_number:string,name:string,viewed_at:string}> */
    public function recentViewed(int $limit = 8): array
    {
        return MaterialView::query()
            ->with('material')
            ->where('user_id', Auth::id())
            ->whereNotNull('viewed_at')
            ->orderByDesc('viewed_at')
            ->limit($limit)
            ->get()
            ->filter(fn (MaterialView $view) => $view->material !== null)
            ->map(fn (MaterialView $view): array => [
                'id' => (int) $view->material_id,
                'part_number' => (string) $view->material->display_part_number,
                'name' => (string) $view->material->name,
                'viewed_at' => (string) $view->viewed_at?->diffForHumans(),
            ])
            ->values()
            ->all();
    }

    /** @return array<string,mixed> */
    protected function toRow(Material $material, float $score): array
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
            'score' => round($score, 1),
        ];
    }
}