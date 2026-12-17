<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Services\EcnService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

/**
 * 全局变更单列表：按状态 / 工程 / 类型 / 截止日筛选，可直接批准、驳回、生效。
 */
class EcnCenter extends Component
{
    use AuthorizesBomActions;

    use WithPagination;

    public const TYPES = [
        'item_change' => '条目变更',
        'material_change' => '物料更换',
        'quantity_change' => '用量调整',
        'alternate_change' => '替代方案',
        'price_change' => '价格调整',
        'document_change' => '文件变更',
        'manual' => '人工变更',
    ];

    public string $keyword = '';

    public string $status = '';

    public string $type = '';

    public string $projectId = '';

    public string $due = '';

    public ?string $flash = null;

    public string $flashTone = 'ok';

    public function updatedKeyword(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedType(): void
    {
        $this->resetPage();
    }

    public function updatedProjectId(): void
    {
        $this->resetPage();
    }

    public function updatedDue(): void
    {
        $this->resetPage();
    }

    public function approve(int $id): void
    {
        $this->act($id, EcnRecord::APPROVED, '已批准，可标记生效');
    }

    public function reject(int $id): void
    {
        $this->act($id, EcnRecord::REJECTED, '已驳回');
    }

    public function effect(int $id): void
    {
        $this->act($id, EcnRecord::EFFECTIVE, '已生效：版本升版并生成只读快照');
    }

    protected function act(int $id, string $to, string $message): void
    {
        $this->authorizeBom();

        $ecn = EcnRecord::query()->findOrFail($id);

        try {
            app(EcnService::class)->transition($ecn, $to);
            $this->flash = $message;
            $this->flashTone = 'ok';
        } catch (Throwable $e) {
            $this->flash = '操作被拒绝：'.$e->getMessage();
            $this->flashTone = 'warn';
        }
    }

    protected function query()
    {
        $query = EcnRecord::query()->with(['project']);

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        if ($this->type !== '') {
            $query->where('change_type', $this->type);
        }

        if ($this->projectId !== '') {
            $query->where('project_id', (int) $this->projectId);
        }

        if (trim($this->keyword) !== '') {
            $keyword = '%'.trim($this->keyword).'%';
            $query->where(function ($inner) use ($keyword): void {
                $inner->where('content', 'like', $keyword)
                    ->orWhere('reason', 'like', $keyword)
                    ->orWhere('impact_assessment', 'like', $keyword)
                    ->orWhere('disposal_plan', 'like', $keyword);
            });
        }

        if ($this->due === 'overdue') {
            $query->whereNotNull('disposal_due_date')->whereDate('disposal_due_date', '<', now()->toDateString())
                ->whereNotIn('status', [EcnRecord::EFFECTIVE, EcnRecord::REJECTED]);
        } elseif ($this->due === 'soon') {
            $query->whereNotNull('disposal_due_date')
                ->whereDate('disposal_due_date', '<=', now()->addDays(7)->toDateString())
                ->whereDate('disposal_due_date', '>=', now()->toDateString())
                ->whereNotIn('status', [EcnRecord::EFFECTIVE, EcnRecord::REJECTED]);
        }

        return $query->latest('id');
    }

    public function render()
    {
        return view('electronics-bom::livewire.ecn.index', [
            'ecns' => $this->query()->paginate(15),
            'projects' => BomProject::query()->orderBy('name')->get(['id', 'name', 'version']),
            'types' => self::TYPES,
            'statuses' => [
                EcnRecord::DRAFT => '草稿',
                EcnRecord::PENDING => '待批准',
                EcnRecord::APPROVED => '已批准',
                EcnRecord::REJECTED => '已驳回',
                EcnRecord::EFFECTIVE => '已生效',
            ],
            'counts' => [
                'pending' => EcnRecord::query()->where('status', EcnRecord::PENDING)->count(),
                'approved' => EcnRecord::query()->where('status', EcnRecord::APPROVED)->count(),
                'effective' => EcnRecord::query()->where('status', EcnRecord::EFFECTIVE)->count(),
            ],
        ])->layout('electronics-bom::layouts.app', ['title' => '变更管理']);
    }
}