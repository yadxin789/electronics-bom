<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Exceptions\ImportRejected;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomImportService;
use ElectronicsBom\Support\AuthorizesBomActions;
use ElectronicsBom\Support\BomCategorySchema;
use ElectronicsBom\Support\EdaBomProfiles;
use Livewire\Component;
use Livewire\WithFileUploads;

class ImportWizard extends Component
{
    use AuthorizesBomActions;

    use WithFileUploads;

    public ?int $projectId = null;

    /** standard = 本包模板 / JSON；eda = PCB 软件导出的 BOM */
    public string $mode = 'standard';

    public string $content = '';

    public $file;

    /** auto 或具体工具（电子料为 altium/kicad…，塑胶五金为 solidworks/creo…） */
    public string $tool = 'auto';

    /** 软件导出的 BOM 落到哪个子表 */
    public string $targetCategory = 'electronic';

    public array $preview = [];

    public array $result = [];

    public function updatedFile(): void
    {
        $this->preview = [];
    }

    public function updatedMode(): void
    {
        $this->preview = [];
        $this->result = [];
    }

    public function updatedTargetCategory(): void
    {
        // 换子表就换一整套列名档案，原来的工具选择不再适用
        $this->tool = 'auto';
        $this->preview = [];
        $this->result = [];
    }

    public function updatedTool(): void
    {
        $this->preview = [];
    }

    public function previewFile(): void
    {
        $this->authorizeBom();

        if (! $this->file) {
            $this->preview = ['error' => '请先选择文件。'];

            return;
        }

        $this->validate(['file' => 'file|max:5120']);

        try {
            $this->preview = app(BomImportService::class)->previewEdaFile(
                $this->file->getRealPath(),
                $this->file->getClientOriginalName(),
                $this->tool,
                $this->targetCategory
            );
        } catch (ImportRejected $e) {
            $this->preview = ['error' => $e->getMessage()];
        }
    }

    public function import(): void
    {
        $this->authorizeBom();

        if (! $this->projectId) {
            $this->result = ['imported' => 0, 'errors' => ['请先选择工程。']];

            return;
        }

        $this->validate(['file' => 'nullable|file|max:5120']);

        $service = app(BomImportService::class);
        $project = BomProject::findOrFail($this->projectId);

        if ($this->mode === 'eda') {
            if (! $this->file) {
                $this->result = ['imported' => 0, 'errors' => ['软件 BOM 导入需要选择 .xlsx 或 .csv 文件。']];

                return;
            }

            try {
                $this->result = $service->importEdaFile(
                    $project,
                    $this->file->getRealPath(),
                    $this->file->getClientOriginalName(),
                    $this->tool,
                    $this->targetCategory
                );
            } catch (ImportRejected $e) {
                $this->result = ['imported' => 0, 'errors' => [$e->getMessage()]];

                return;
            }

            $this->reset('file', 'preview');

            return;
        }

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

        $this->result = $service->import($project, $rows);
        $this->reset('file', 'content');
    }

    public function render()
    {
        $family = BomCategorySchema::importFamily($this->targetCategory);

        return view('electronics-bom::livewire.import-wizard', [
            'projects' => BomProject::pluck('name', 'id'),
            'categories' => BomCategorySchema::all(),
            'family' => $family,
            'tools' => array_merge(
                ['auto' => '自动识别'],
                array_map(static fn (array $profile): string => (string) ($profile['label'] ?? ''), EdaBomProfiles::all($family))
            ),
        ])->layout('electronics-bom::layouts.app', ['title' => 'BOM 导入']);
    }
}
