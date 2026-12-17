<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Exceptions\ImportRejected;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomImportService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;
use Livewire\WithFileUploads;

class ImportWizard extends Component
{
    use AuthorizesBomActions;

    use WithFileUploads;

    public ?int $projectId = null;

    public string $content = '';

    public $file;

    public array $result = [];

    public function import(): void
    {
        $this->authorizeBom();
        if (! $this->projectId) {
            $this->result = ['imported' => 0, 'errors' => ['请先选择工程。']];

            return;
        }

        $this->validate(['file' => 'nullable|file|max:5120']);

        $service = app(BomImportService::class);

        if ($this->file) {
            try {
                $rows = $service->rowsFromFile($this->file->getRealPath(), $this->file->getClientOriginalName());
            } catch (ImportRejected $e) {
                $this->result = ['imported' => 0, 'errors' => [$e->getMessage()]];

                return;
            }

            if ($rows === []) {
                $this->result = ['imported' => 0, 'errors' => ['未从文件中读取到数据行，请检查首行表头与内容。']];

                return;
            }
        } else {
            $rows = json_decode($this->content, true);

            if (! is_array($rows)) {
                $this->result = ['imported' => 0, 'errors' => ['内容必须是 JSON 数组，或选择 Excel/CSV 文件。']];

                return;
            }

            $maxRows = (int) config('electronics-bom.import.max_rows', 5000);

            if (count($rows) > $maxRows) {
                $this->result = ['imported' => 0, 'errors' => ["数据行超过上限（{$maxRows} 行），请拆分后分次导入。"]];

                return;
            }
        }

        $this->result = $service->import(BomProject::findOrFail($this->projectId), $rows);
        $this->reset('file', 'content');
    }

    public function render()
    {
        return view('electronics-bom::livewire.import-wizard', [
            'projects' => BomProject::pluck('name', 'id'),
        ])->layout('electronics-bom::layouts.app', ['title' => 'BOM 导入']);
    }
}
