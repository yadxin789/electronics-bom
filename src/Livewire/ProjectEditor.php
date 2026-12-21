<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Events\BomReleased;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Supplier;
use ElectronicsBom\Services\BomRowsService;
use ElectronicsBom\Services\BomValidationService;
use ElectronicsBom\Services\MaterialSearchService;
use ElectronicsBom\Services\SnapshotService;
use ElectronicsBom\Support\AuthorizesBomActions;
use ElectronicsBom\Support\BomCategorySchema;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use RuntimeException;

class ProjectEditor extends Component
{
    use AuthorizesBomActions;

    public BomProject $project;

    public string $tab = 'table';

    /** 当前展示的子表：electronic / plastic / hardware / assembly / auxiliary / packaging */
    #[Url(as: 'cat', except: 'electronic')]
    public string $category = 'electronic';

    public ?int $selectedRowId = null;

    public bool $showAddPanel = false;

    public string $materialKeyword = '';

    public array $materialResults = [];

    public array $selected = [];

    public float $targetQuantity = 1.0;

    public string $costMode = 'with_attrition';

    public array $hiddenColumns = [];

    public string $message = '';

    public string $errorMessage = '';

    /** 列字典：键 => [标题, 默认显示, 宽度] */
    public const COLUMNS = [
        'line_no' => ['行号', true, 56],
        'level' => ['层级', true, 56],
        'designators' => ['位号', true, 140],
        'part_number' => ['内部料号', true, 140],
        'name' => ['物料名称', true, 180],
        'spec_text' => ['规格描述', true, 220],
        'category' => ['材料大类', true, 90],
        'brand' => ['品牌', true, 90],
        'mpn' => ['制造商 / MPN', true, 150],
        'supplier' => ['供应商', true, 130],
        'supplier_code' => ['供应商编码', true, 130],
        'barcode' => ['厂商条码', true, 130],
        'package' => ['封装/尺寸', true, 100],
        'quantity' => ['用量', true, 80],
        'unit' => ['单位', true, 60],
        'attrition' => ['损耗率', true, 70],
        'unit_price' => ['单价', true, 90],
        'amount' => ['金额', true, 100],
        'alternate' => ['替代组', false, 100],
        'is_critical' => ['关键件', false, 70],
        'assembly_method' => ['装配方式', false, 100],
        'lifecycle' => ['生命周期', false, 90],
        'attachments' => ['附件', false, 60],
        'rounding_multiple' => ['取整倍数', false, 80],
        'setup_quantity' => ['准备量', false, 80],
        'notes' => ['备注', false, 160],
    ];

    public function mount(int|BomProject $project): void
    {
        $this->project = $project instanceof BomProject
            ? $project
            : BomProject::findOrFail($project);

        $this->hiddenColumns = session('ebom.bom.hidden_columns', []);
        $this->targetQuantity = (float) session('ebom.bom.target_quantity', 1);

        if (! BomCategorySchema::has($this->category)) {
            $this->category = 'electronic';
        }

        // 老数据没有行号：进页面时补算一次（只改派生的行号/层级/路径，不动业务字段）
        $needsRenumber = BomItem::query()
            ->where('project_id', $this->project->getKey())
            ->where('line_no', 0)
            ->exists();

        if ($needsRenumber) {
            $this->rowsService()->renumber($this->project);
        }
    }

    /**
     * 切换子表：清空跨表的勾选与当前行，避免批量操作误伤别的子表。
     */
    public function switchCategory(string $category): void
    {
        if (! BomCategorySchema::has($category)) {
            return;
        }

        $this->category = $category;
        $this->selected = [];
        $this->selectedRowId = null;
        $this->errorMessage = '';
    }

    protected function rowsService(): BomRowsService
    {
        return app(BomRowsService::class);
    }

    // ---------------------------------------------------------------- 状态流转

    public function verify(): void
    {
        $this->authorizeBom();
        app(BomValidationService::class)->validate($this->project);
        $this->project->refresh();
        $this->message = 'BOM 已验证，可提交评审';
        $this->errorMessage = '';
    }

    public function publish(): void
    {
        $this->authorizeBom();

        if ($this->project->status !== BomProject::REVIEW) {
            session()->flash('ebom.error', '请先「提交评审」，评审通过后再发布。');

            return;
        }

        $blocking = $this->blockingCount();

        if ($blocking > 0) {
            $this->errorMessage = '存在 '.$blocking.' 个阻断项，修正后才能发布';

            return;
        }

        app(BomValidationService::class)->assertCanPublish($this->project);
        $this->project->status = BomProject::RELEASED;
        $this->project->save();
        $this->project->refresh();

        $snapshot = app(SnapshotService::class)->create($this->project);
        $this->dispatch('ebom-project-updated');
        event(new BomReleased(
            (int) $this->project->id,
            (int) $snapshot->id,
            (string) $this->project->version
        ));
    }

    public function submitReview(): void
    {
        $this->authorizeBom();

        if ($this->project->status !== BomProject::DRAFT) {
            session()->flash('ebom.error', '只有草稿状态的工程可以提交评审。');

            return;
        }

        $issues = $this->rowsService()->issues($this->project);
        $blocking = array_values(array_filter($issues, fn (array $issue): bool => $issue['level'] === 'blocking'));

        if ($blocking !== []) {
            $this->errorMessage = '有 '.count($blocking).' 个阻断项未通过：'.$blocking[0]['message'];

            return;
        }

        try {
            app(BomValidationService::class)->assertCanPublish($this->project);
        } catch (\LogicException $exception) {
            $this->errorMessage = $exception->getMessage();

            return;
        }

        $this->project->status = BomProject::REVIEW;
        $this->project->save();
        $this->project->refresh();
        $this->dispatch('ebom-project-updated');
        $this->message = '已提交评审，待评审通过后发布';
    }

    public function rejectReview(): void
    {
        $this->authorizeBom();

        if ($this->project->status !== BomProject::REVIEW) {
            session()->flash('ebom.error', '只有评审中的工程可以驳回。');

            return;
        }

        $this->project->status = BomProject::DRAFT;
        $this->project->save();
        $this->project->refresh();
        $this->dispatch('ebom-project-updated');
        $this->message = '评审已驳回，工程退回草稿';
    }

    public function snapshot(): void
    {
        $this->authorizeBom('bom.snapshot');
        app(SnapshotService::class)->create($this->project);
        $this->message = '快照已生成';
    }

    // ---------------------------------------------------------------- 行编辑

    public function selectRow(int $itemId): void
    {
        $this->selectedRowId = $this->selectedRowId === $itemId ? null : $itemId;
    }

    public function toggleSelect(int $itemId): void
    {
        if (in_array($itemId, $this->selected, true)) {
            $this->selected = array_values(array_diff($this->selected, [$itemId]));

            return;
        }

        $this->selected[] = $itemId;
    }

    public function selectAll(): void
    {
        $ids = BomItem::query()->where('project_id', $this->project->getKey())->pluck('id')->all();
        $this->selected = count($this->selected) === count($ids) ? [] : $ids;
    }

    public function updateCell(int $itemId, string $field, mixed $value): void
    {
        $this->authorizeBom();

        try {
            $this->rowsService()->updateCell($this->project, $itemId, $field, $value);
            $this->message = '已保存';
            $this->errorMessage = '';
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }

        $this->project->refresh();
    }

    public function moveRow(int $itemId, int $direction): void
    {
        $this->authorizeBom();

        try {
            $this->rowsService()->move($this->project, $itemId, $direction);
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function indentRow(int $itemId): void
    {
        $this->authorizeBom();

        try {
            $this->rowsService()->indent($this->project, $itemId);
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function outdentRow(int $itemId): void
    {
        $this->authorizeBom();
        $this->rowsService()->outdent($this->project, $itemId);
    }

    public function deleteRow(int $itemId): void
    {
        $this->authorizeBom();

        try {
            $this->rowsService()->deleteRows($this->project, [$itemId]);
            $this->selected = array_values(array_diff($this->selected, [$itemId]));
            $this->selectedRowId = null;
            $this->message = '行已删除';
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    // ---------------------------------------------------------------- 添加物料

    public function openAddPanel(): void
    {
        $this->showAddPanel = true;
        $this->materialKeyword = '';
        $this->materialResults = [];
    }

    public function closeAddPanel(): void
    {
        $this->showAddPanel = false;
    }

    public function searchMaterials(): void
    {
        $keyword = trim($this->materialKeyword);

        if ($keyword === '') {
            $this->materialResults = [];

            return;
        }

        $result = app(MaterialSearchService::class)->search($keyword, [], 12);
        $this->materialResults = $result['materials'] ?? [];
    }

    /**
     * 扫码枪回车即加入：先按条码精确命中，再回落到关键词搜索。
     */
    public function addByBarcode(): void
    {
        $this->searchMaterials();

        if (count($this->materialResults) === 1) {
            $this->addMaterial((int) $this->materialResults[0]['id']);
        }
    }

    public function addMaterial(int $materialId): void
    {
        $this->authorizeBom();

        try {
            $parentId = $this->selectedRowId;
            $item = $this->rowsService()->addRow($this->project, $materialId, $parentId);
            $this->selectedRowId = $item->getKey();

            // 物料大类决定进哪张子表：加了别类的料就跟着跳过去，避免"加错表"
            $this->category = (string) $item->category;
            $this->message = '已加入「'.$item->categoryLabel().'」1 行';
            $this->errorMessage = '';
            $this->showAddPanel = false;
            $this->materialResults = [];
            $this->materialKeyword = '';
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }

        $this->project->refresh();
    }

    // ---------------------------------------------------------------- 批量操作

    public function batchDelete(): void
    {
        $this->authorizeBom();

        if ($this->selected === []) {
            $this->errorMessage = '先勾选要删除的行';

            return;
        }

        try {
            $count = $this->rowsService()->deleteRows($this->project, $this->selected);
            $this->message = '已删除 '.$count.' 行';
            $this->selected = [];
            $this->selectedRowId = null;
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }
    }

    public function batchSet(string $field, mixed $value): void
    {
        $this->authorizeBom();

        if ($this->selected === []) {
            $this->errorMessage = '先勾选要修改的行';

            return;
        }

        $payload = [];

        foreach ($this->selected as $id) {
            $payload[(int) $id] = [$field => $value];
        }

        try {
            $count = $this->rowsService()->saveBatch($this->project, $payload);
            $this->message = '已批量更新 '.$count.' 行';
            $this->errorMessage = '';
        } catch (RuntimeException $e) {
            $this->errorMessage = $e->getMessage();
        }

        $this->project->refresh();
    }

    public function batchAttrition(string $value): void
    {
        $this->batchSet('attrition', (float) $value);
    }

    public function batchAssembly(string $value): void
    {
        $this->batchSet('assembly_method', $value === '' ? null : $value);
    }

    // ---------------------------------------------------------------- 列与成本

    public function toggleColumn(string $column): void
    {
        $valid = array_map(fn (array $field): string => (string) $field['key'], BomCategorySchema::fields($this->category));

        if (! in_array($column, $valid, true)) {
            return;
        }

        $all = $this->hiddenColumns;
        $hidden = $all[$this->category] ?? [];

        if (in_array($column, $hidden, true)) {
            $hidden = array_values(array_diff($hidden, [$column]));
        } else {
            $hidden[] = $column;
        }

        $all[$this->category] = $hidden;
        $this->hiddenColumns = $all;
        session(['ebom.bom.hidden_columns' => $all]);
    }

    public function showColumn(string $column): bool
    {
        return ! in_array($column, $this->hiddenColumns[$this->category] ?? [], true);
    }

    public function setTargetQuantity(string $value): void
    {
        $this->targetQuantity = max(1, (float) $value);
        session(['ebom.bom.target_quantity' => $this->targetQuantity]);
    }

    public function setCostMode(string $mode): void
    {
        $this->costMode = in_array($mode, ['base', 'with_attrition', 'full'], true) ? $mode : 'with_attrition';
    }

    /**
     * 导出当前子表（UTF-8 BOM，Excel 直接打开不乱码）。
     *
     * 表头取 config/bom-categories.php 的定义，所以电子料导出的就是
     * 序号/位号/内部料号/名称(Comment)/封装/规格(Description)/数量… 这一套。
     */
    public function exportCsv()
    {
        $this->authorizeBom('bom.export');

        $fields = BomCategorySchema::fields($this->category);

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_map(fn (array $field): string => (string) $field['label'], $fields));

        foreach ($this->rows() as $row) {
            $line = [];

            foreach ($fields as $field) {
                $key = (string) $field['key'];
                $value = $key === 'designator'
                    ? implode(',', $row->designators ?? [])
                    : $row->columnValue($key, $this->targetQuantity);

                if (is_bool($value)) {
                    $value = $value ? '是' : '否';
                } elseif (is_array($value)) {
                    $value = implode(',', $value);
                } else {
                    $value = $value === null ? '' : (string) $value;
                }

                // 防公式注入：Excel 会把 = + - @ 开头的文本当公式
                if ($value !== '' && preg_match('/^[=+\-@]/', $value)) {
                    $value = "'".$value;
                }

                $line[] = $value;
            }

            fputcsv($handle, $line);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return response()->streamDownload(
            function () use ($csv): void {
                echo $csv;
            },
            'bom-'.$this->project->id.'-'.$this->category.'-'.date('Ymd-His').'.csv',
            ['Content-Type' => 'text/csv; charset=UTF-8']
        );
    }

    #[On('ebom-project-updated')]
    public function refreshProject(): void
    {
        $this->project->refresh();
    }

    public function blockingCount(): int
    {
        return count(array_filter(
            $this->rowsService()->issues($this->project),
            fn (array $issue): bool => $issue['level'] === 'blocking'
        ));
    }

    /**
     * @return \Illuminate\Support\Collection<int, BomItem>
     */
    protected function rows()
    {
        return BomItem::query()
            ->where('project_id', $this->project->getKey())
            ->where('category', $this->category)
            ->with(['material.category', 'material.brand', 'material.mpns.manufacturer', 'material.primaryBarcode', 'material.defaultSupplier', 'material.defaultSupplierPart', 'material.supplierParts.supplier', 'supplier', 'supplierPart.supplier'])
            ->orderBy('line_no')
            ->get();
    }

    public function render()
    {
        $rows = $this->rows();
        $issues = $this->rowsService()->issues($this->project);
        $summary = $this->rowsService()->summary($this->project, $this->targetQuantity);
        $cost = $this->rowsService()->cost($this->project, $this->targetQuantity, $this->costMode);

        $columns = BomCategorySchema::fields($this->category);
        $hidden = $this->hiddenColumns[$this->category] ?? [];

        $categoryCounts = BomItem::query()
            ->where('project_id', $this->project->getKey())
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category')
            ->all();

        $categories = BomCategorySchema::all();
        $labels = [];

        foreach ($categories as $key => $definition) {
            $labels[$key] = ['label' => $definition['label'], 'short' => $definition['short'] ?? $definition['label']];
        }

        return view('electronics-bom::livewire.project-editor', [
            'rows' => $rows,
            'issues' => $issues,
            'summary' => $summary,
            'cost' => $cost,
            'suppliers' => Supplier::query()->orderBy('name')->get(['id', 'name', 'code']),
            'categories' => $labels,
            'categoryCounts' => $categoryCounts,
            'categoryDescription' => (string) (BomCategorySchema::get($this->category)['description'] ?? ''),
            'columns' => $columns,
            'visible' => array_values(array_filter(array_map(
                fn (array $field): string => (string) $field['key'],
                $columns
            ), fn (string $key): bool => ! in_array($key, $hidden, true))),
            'selectedRow' => $this->selectedRowId ? $rows->firstWhere('id', $this->selectedRowId) : null,
            'blockingCount' => count(array_filter($issues, fn (array $issue): bool => $issue['level'] === 'blocking')),
            'warningCount' => count(array_filter($issues, fn (array $issue): bool => $issue['level'] === 'warning')),
        ])->layout('electronics-bom::layouts.app', [
            'title' => $this->project->name,
        ]);
    }
}