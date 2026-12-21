<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomExportService;
use ElectronicsBom\Services\ExportFileService;
use Livewire\Component;

class ExportPanel extends Component
{
    public ?int $projectId = null;

    public string $type = 'quote';

    /** union = 并集表头；altium = 电子料 sheet 用 Altium 列名 */
    public string $sixStyle = 'union';

    public function downloadSixSheets()
    {
        $path = app(ExportFileService::class)->excelSixSheets($this->project(), $this->sixStyle);

        return response()->download($path, 'bom-six-sheets.xlsx')->deleteFileAfterSend(true);
    }

    public function download()
    {
        $project = BomProject::findOrFail($this->projectId);
        $rows = app(BomExportService::class)->rows($project, $this->type);
        $csv = implode("\n", array_map(fn (array $row): string => implode(',', array_map(
            fn ($cell): string => '"'.str_replace('"', '""', (string) $cell).'"',
            $row
        )), $rows));

        return response()->streamDownload(function () use ($csv): void {
            echo "\xEF\xBB\xBF".$csv;
        }, 'bom-'.$this->type.'.csv');
    }

    public function downloadExcel()
    {
        $path = app(ExportFileService::class)->excel($this->project(), $this->type);

        return response()->download($path, 'bom-'.$this->type.'.xlsx')->deleteFileAfterSend(true);
    }

    public function downloadPdf()
    {
        $path = app(ExportFileService::class)->pdf($this->project(), $this->type);

        return response()->download($path, 'bom-'.$this->type.'.pdf')->deleteFileAfterSend(true);
    }

    public function downloadZip()
    {
        $path = app(ExportFileService::class)->zip($this->project());

        return response()->download($path, 'bom-archive.zip')->deleteFileAfterSend(true);
    }

    protected function project(): BomProject
    {
        return BomProject::findOrFail($this->projectId);
    }

    public function render()
    {
        return view('electronics-bom::livewire.export-panel', [
            'projects' => BomProject::pluck('name', 'id'),
        ])->layout('electronics-bom::layouts.app', ['title' => 'BOM 导出']);
    }
}
