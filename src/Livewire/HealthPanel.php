<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Exports\HealthCheckExport;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomHealthCheckService;
use Livewire\Component;

class HealthPanel extends Component
{
    public ?int $projectId = null;

    public function check(): array
    {
        if (! $this->projectId) {
            return [];
        }

        return app(BomHealthCheckService::class)->check(BomProject::findOrFail($this->projectId));
    }

    public function download()
    {
        $rows = app(HealthCheckExport::class)->rows($this->check());
        $csv = implode("\n", array_map(fn (array $row): string => implode(',', array_map(
            fn ($cell): string => '"'.str_replace('"', '""', (string) $cell).'"',
            $row
        )), $rows));

        return response()->streamDownload(function () use ($csv): void {
            echo "\xEF\xBB\xBF".$csv;
        }, 'bom-health.csv');
    }

    public function render()
    {
        return view('electronics-bom::livewire.health-panel', [
            'projects' => BomProject::pluck('name', 'id'),
            'issues' => $this->check(),
        ])->layout('electronics-bom::layouts.app', ['title' => 'BOM 健康检查']);
    }
}
