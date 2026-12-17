<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\ExportCenterService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * 导出中心（T604）：9 种模板 × 可选列 × 工程范围 × xlsx/csv。
 */
class ExportCenter extends Component
{
    use AuthorizesBomActions;

    public string $template = 'bom_full';

    public ?int $projectId = null;

    /** @var array<int,string> */
    public array $columns = [];

    public string $format = 'xlsx';

    public float $targetQty = 1;

    public ?string $flash = null;

    public function mount(): void
    {
        $this->columns = array_keys(app(ExportCenterService::class)->columnsFor($this->template));
        $this->projectId = BomProject::query()->orderByDesc('id')->value('id');
    }

    public function updatedTemplate(): void
    {
        $this->columns = array_keys(app(ExportCenterService::class)->columnsFor($this->template));
        $this->flash = null;
    }

    public function selectAllColumns(): void
    {
        $this->columns = array_keys(app(ExportCenterService::class)->columnsFor($this->template));
    }

    public function export()
    {
        $this->authorizeBom('bom.export');

        $service = app(ExportCenterService::class);
        $result = $service->build(
            $this->template,
            $this->projectId,
            $this->columns,
            max(0.0001, (float) $this->targetQty)
        );

        if ($result['rows'] === []) {
            $this->flash = '没有可导出的数据：换一个模板、工程或时间范围再试。';

            return null;
        }

        $filename = 'bom-'.$this->template.'-'.now()->format('YmdHis');

        if ($this->format === 'csv') {
            $lines = [implode(',', array_map(fn ($h): string => '"'.str_replace('"', '""', (string) $h).'"', $result['headers']))];

            foreach ($result['rows'] as $row) {
                $lines[] = implode(',', array_map(fn ($cell): string => '"'.str_replace('"', '""', (string) $cell).'"', $row));
            }

            $csv = implode("\n", $lines);

            return response()->streamDownload(function () use ($csv): void {
                echo "\xEF\xBB\xBF".$csv;
            }, $filename.'.csv');
        }

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($result['title'], 0, 30) ?: '导出');

        foreach (array_merge([$result['headers']], $result['rows']) as $rowIndex => $row) {
            foreach (array_values($row) as $columnIndex => $cell) {
                $sheet->setCellValueExplicit(
                    [$columnIndex + 1, $rowIndex + 1],
                    is_scalar($cell) ? (string) $cell : json_encode($cell, JSON_UNESCAPED_UNICODE),
                    \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING
                );
            }
        }

        foreach (range(1, max(1, count($result['headers']))) as $columnIndex) {
            $sheet->getColumnDimensionByColumn($columnIndex)->setAutoSize(true);
        }

        $path = storage_path('app/'.config('electronics-bom.storage.path', 'electronics-bom/specs').'/exports');
        if (! is_dir($path)) {
            mkdir($path, 0775, true);
        }

        $file = $path.DIRECTORY_SEPARATOR.$filename.'.xlsx';
        (new Xlsx($spreadsheet))->save($file);

        return response()->download($file, $filename.'.xlsx')->deleteFileAfterSend(true);
    }

    public function render()
    {
        $service = app(ExportCenterService::class);
        $definition = ExportCenterService::TEMPLATES[$this->template] ?? ExportCenterService::TEMPLATES['bom_full'];

        $preview = $service->build(
            $this->template,
            $this->projectId,
            $this->columns === [] ? [] : $this->columns,
            max(0.0001, (float) $this->targetQty),
            50
        );

        return view('electronics-bom::livewire.export-center', [
            'templates' => ExportCenterService::TEMPLATES,
            'definition' => $definition,
            'availableColumns' => $definition['columns'],
            'preview' => array_slice($preview['rows'], 0, 8),
            'previewHeaders' => $preview['headers'],
            'totalRows' => count($preview['rows']),
            'projects' => BomProject::query()->orderByDesc('id')->get(['id', 'name', 'version']),
        ])->layout('electronics-bom::layouts.app', ['title' => '导出中心']);
    }
}