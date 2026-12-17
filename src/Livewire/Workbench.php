<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Document;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Services\BomRowsService;
use ElectronicsBom\Services\MaterialSearchService;
use Livewire\Component;

/**
 * 工作台：一眼看清“有多少料、多少 BOM、缺什么、最近动过什么”。
 */
class Workbench extends Component
{
    public function render()
    {
        $monthStart = now()->startOfMonth();

        $materialCount = Material::query()->count();
        $newMaterials = Material::query()->where('created_at', '>=', $monthStart)->count();

        $draft = BomProject::query()->where('status', BomProject::DRAFT)->count();
        $review = BomProject::query()->where('status', BomProject::REVIEW)->count();
        $released = BomProject::query()->where('status', BomProject::RELEASED)->count();

        $missingPrice = BomItem::query()->whereNull('unit_price')->count();
        $noSupplier = BomItem::query()->whereNull('supplier_id')->count();

        $documentCount = Document::query()->count();
        $trashCount = Document::onlyTrashed()->count();

        // 6 大类分布
        $distribution = MaterialCategory::query()
            ->roots()
            ->get()
            ->map(function (MaterialCategory $root) {
                $count = Material::query()
                    ->whereHas('category', fn ($query) => $query->where('path', $root->code)->orWhere('path', 'like', $root->code.'/%'))
                    ->count();

                return ['code' => $root->code, 'name' => $root->name, 'count' => $count];
            })
            ->all();

        $rows = app(BomRowsService::class);

        $projects = BomProject::query()
            ->withCount('items')
            ->orderByDesc('updated_at')
            ->limit(6)
            ->get()
            ->map(function (BomProject $project) use ($rows): array {
                $summary = $rows->summary($project);

                return [
                    'id' => $project->id,
                    'name' => $project->name,
                    'version' => $project->version,
                    'status' => $project->status,
                    'items' => $project->items_count,
                    'missing_price' => $summary['missing_price'] ?? 0,
                    'cost' => $summary['total_cost'] ?? 0,
                    'updated_at' => $project->updated_at?->diffForHumans(),
                ];
            })
            ->all();

        $documents = Document::query()
            ->with('currentVersion')
            ->latest('updated_at')
            ->limit(6)
            ->get();

        $search = app(MaterialSearchService::class);

        return view('electronics-bom::livewire.workbench', [
            'materialCount' => $materialCount,
            'newMaterials' => $newMaterials,
            'draft' => $draft,
            'review' => $review,
            'released' => $released,
            'missingPrice' => $missingPrice,
            'noSupplier' => $noSupplier,
            'documentCount' => $documentCount,
            'trashCount' => $trashCount,
            'distribution' => $distribution,
            'projects' => $projects,
            'documents' => $documents,
            'recentSearches' => $search->recent(8),
        ])->layout('electronics-bom::layouts.app', ['title' => '工作台']);
    }
}