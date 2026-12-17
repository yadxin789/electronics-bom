<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomImportService;
use Livewire\Component;

class ImportWizard extends Component
{
    public ?int $projectId = null;

    public string $content = '';

    public array $result = [];

    public function import(): void
    {
        $rows = json_decode($this->content, true);

        if (! is_array($rows)) {
            $this->result = ['imported' => 0, 'errors' => ['内容必须是 JSON 数组。']];

            return;
        }

        $this->result = app(BomImportService::class)->import(
            BomProject::findOrFail($this->projectId),
            $rows
        );
    }

    public function render()
    {
        return view('electronics-bom::livewire.import-wizard', [
            'projects' => BomProject::pluck('name', 'id'),
        ]);
    }
}
