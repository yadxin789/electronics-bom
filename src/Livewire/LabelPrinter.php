<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\LabelPrint;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Services\BarcodeService;
use ElectronicsBom\Services\SettingService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Illuminate\Support\Facades\DB;
use Livewire\Component;

/**
 * 物料标签打印（T601/T603）：三种规格、单打/批量、打印留痕。
 */
class LabelPrinter extends Component
{
    use AuthorizesBomActions;

    /** 规格 => [宽 mm, 高 mm, 每页张数（A4 估算）] */
    public const SIZES = [
        '70x50' => [70, 50],
        '50x30' => [50, 30],
        '40x30' => [40, 30],
    ];

    public string $template = '70x50';

    public int $copies = 1;

    /** @var array<int,int> */
    public array $selected = [];

    public string $keyword = '';

    public ?string $flash = null;

    public string $flashTone = 'ok';

    public function mount(): void
    {
        $settings = app(SettingService::class);
        $this->template = (string) $settings->get('labels.default_template', '70x50');
        $this->copies = (int) $settings->get('labels.copies', 1);

        $ids = array_filter(array_map('intval', explode(',', (string) request()->query('materials', ''))));
        $this->selected = array_values(array_unique($ids));
    }

    public function add(int $materialId): void
    {
        if (! in_array($materialId, $this->selected, true)) {
            $this->selected[] = $materialId;
        }

        $this->flash = null;
    }

    public function remove(int $materialId): void
    {
        $this->selected = array_values(array_filter($this->selected, fn (int $id): bool => $id !== $materialId));
    }

    public function clear(): void
    {
        $this->selected = [];
        $this->flash = null;
    }

    public function setTemplate(string $template): void
    {
        if (array_key_exists($template, self::SIZES)) {
            $this->template = $template;
        }
    }

    /**
     * 记录打印并从浏览器唤起打印对话框（前端 $wire.print().then(print)）。
     */
    public function print(): void
    {
        $this->authorizeBom('bom.label.print');

        if ($this->selected === []) {
            $this->flash = '请先添加要打印的物料。';
            $this->flashTone = 'warn';

            return;
        }

        $copies = max(1, min(200, $this->copies));
        $materials = Material::query()->whereIn('id', $this->selected)->get();

        foreach ($materials as $material) {
            LabelPrint::create([
                'material_id' => $material->id,
                'template' => $this->template,
                'copies' => $copies,
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);

            // 条码自身的打印计数（审计用）
            $material->barcodes()->update([
                'print_count' => DB::raw('print_count + '.$copies),
                'last_printed_at' => now(),
            ]);
        }

        $this->flash = '已记录 '.$materials->count().' 个物料 × '.$copies.' 份（'.$this->template.'），请在弹出的打印对话框确认。';
        $this->flashTone = 'ok';
    }

    public function render()
    {
        $barcodes = app(BarcodeService::class);

        $selectedMaterials = Material::query()
            ->with(['category', 'defaultSupplier', 'brand', 'primaryBarcode'])
            ->whereIn('id', $this->selected)
            ->get()
            ->sortBy(fn (Material $material): int => (int) array_search($material->id, $this->selected, true))
            ->values();

        $labels = $selectedMaterials->map(function (Material $material) use ($barcodes): array {
            $payload = $barcodes->payloadFor($material);

            return [
                'material' => $material,
                'payload' => $payload,
                'code128' => $barcodes->svg('code128', $payload, ['module' => 1, 'height' => 28]),
                'qr' => $barcodes->svg('qr', $payload),
            ];
        })->all();

        $results = collect();

        if (trim($this->keyword) !== '') {
            $keyword = '%'.trim($this->keyword).'%';
            $results = Material::query()
                ->with(['category'])
                ->where(function ($query) use ($keyword): void {
                    $query->where('part_number', 'like', $keyword)
                        ->orWhere('name', 'like', $keyword);
                })
                ->orderBy('part_number')
                ->limit(8)
                ->get();
        }

        return view('electronics-bom::livewire.label-printer', [
            'labels' => $labels,
            'results' => $results,
            'sizes' => self::SIZES,
            'size' => self::SIZES[$this->template] ?? self::SIZES['70x50'],
            'printedToday' => LabelPrint::query()->whereDate('created_at', now()->toDateString())->sum('copies'),
        ])->layout('electronics-bom::layouts.print', ['title' => '物料标签']);
    }
}