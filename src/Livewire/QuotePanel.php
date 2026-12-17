<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Models\Supplier;
use ElectronicsBom\Models\SupplierPart;
use ElectronicsBom\Services\BomValidationService;
use ElectronicsBom\Services\QuoteTierMatcher;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;

class QuotePanel extends Component
{
    use AuthorizesBomActions;

    public int $projectId;

    public ?int $materialId = null;

    /** 绑定到具体供应商料号（SPN）；为空表示通用报价 */
    public ?int $supplierPartId = null;

    public ?int $supplierId = null;

    public string $spn = '';

    public string $newSupplierName = '';

    public float $moq = 100;

    public float $unitPrice = 0;

    public int $leadTime = 0;

    public string $currency = 'CNY';

    /** 目标采购数量，用于验证阶梯价命中 */
    public float $targetQty = 1000;

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function createSupplier(): void
    {
        $this->authorizeBom();
        $this->validate(['newSupplierName' => 'required|string|max:120'], [], ['newSupplierName' => '供应商名称']);

        $supplier = Supplier::firstOrCreate(['name' => trim($this->newSupplierName)]);
        $this->reset('newSupplierName');
        session()->flash('ebom.message', '供应商已创建，请在供应商下拉中选择');
    }

    public function bindSupplierPart(): void
    {
        $this->authorizeBom();
        $this->validate([
            'materialId' => 'required|integer',
            'supplierId' => 'required|integer',
            'spn' => 'required|string|max:120',
        ], [], ['supplierId' => '供应商', 'spn' => '供应商料号']);

        $part = SupplierPart::firstOrCreate([
            'material_id' => (int) $this->materialId,
            'supplier_id' => (int) $this->supplierId,
            'spn' => trim($this->spn),
        ]);

        $this->supplierPartId = $part->id;
        $this->reset('spn');
        session()->flash('ebom.message', '供应商料号已绑定');
    }

    public function add(): void
    {
        $this->authorizeBom();
        $this->validate([
            'materialId' => 'required|integer',
            'moq' => 'numeric|min:0.0001',
            'unitPrice' => 'numeric|min:0',
            'currency' => 'size:3',
        ], [], ['materialId' => '物料', 'moq' => '最小起订量', 'unitPrice' => '单价']);

        QuoteTier::updateOrCreate(
            [
                'material_id' => (int) $this->materialId,
                'supplier_part_id' => $this->supplierPartId ?: null,
                'moq' => $this->moq,
            ],
            [
                'unit_price' => $this->unitPrice,
                'currency' => $this->currency,
                'lead_time_days' => $this->leadTime > 0 ? $this->leadTime : null,
            ]
        );

        app(BomValidationService::class)->markStale(BomProject::findOrFail($this->projectId));
        session()->flash('ebom.message', '阶梯价已保存');
    }

    public function render()
    {
        $project = BomProject::with('items.material')->findOrFail($this->projectId);

        $tiers = $this->materialId
            ? QuoteTier::with('supplierPart.supplier')
                ->where('material_id', $this->materialId)
                ->orderBy('moq')
                ->get()
            : collect();

        $match = app(QuoteTierMatcher::class)->match($tiers, $this->targetQty);

        $matcher = app(QuoteTierMatcher::class);

        $comparison = $tiers
            ->groupBy(fn (QuoteTier $tier): string => (string) ($tier->supplier_part_id ?? 'general'))
            ->map(function ($group) use ($matcher): array {
                /** @var QuoteTier $first */
                $first = $group->first();
                $hit = $matcher->match($group, $this->targetQty);
                $price = $hit['tier'] ? (float) $hit['tier']->unit_price : null;

                return [
                    'label' => $first->supplierPart
                        ? ($first->supplierPart->supplier?->name.' · '.$first->supplierPart->spn)
                        : '通用报价',
                    'tier' => $hit['tier'],
                    'below_moq' => $hit['below_moq'],
                    'cost' => $price === null ? null : $price * $this->targetQty,
                    'currency' => $first->currency,
                ];
            })
            ->sortBy(fn (array $row): float => $row['cost'] ?? PHP_FLOAT_MAX)
            ->values();

        return view('electronics-bom::livewire.parts.quote-panel', [
            'materials' => $project->items->pluck('material')->filter()->unique('id')->sortBy('part_number')->values(),
            'tiers' => $tiers,
            'comparison' => $comparison,
            'suppliers' => Supplier::orderBy('name')->get(),
            'supplierParts' => $this->materialId
                ? SupplierPart::with('supplier')->where('material_id', $this->materialId)->get()
                : collect(),
            'matchedTier' => $match['tier'],
            'belowMoq' => $match['below_moq'],
        ])->layout('electronics-bom::layouts.app', ['title' => '阶梯报价']);
    }
}
