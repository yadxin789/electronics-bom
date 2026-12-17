<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Services\EcnService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Throwable;

/**
 * 变更单详情：影响评估、旧料处置、生效方式，以及审批流转按钮。
 */
class EcnDetail extends Component
{
    use AuthorizesBomActions;

    public EcnRecord $ecn;

    public string $impactAssessment = '';

    public string $disposalPlan = '';

    public string $disposalOwner = '';

    public string $disposalDueDate = '';

    public string $effectiveMode = EcnRecord::MODE_IMMEDIATE;

    public string $effectiveDate = '';

    public string $effectiveBatch = '';

    public string $decisionNote = '';

    public ?string $flash = null;

    public string $flashTone = 'ok';

    public function mount(EcnRecord $ecn): void
    {
        $this->ecn = $ecn->load('project');
        $this->impactAssessment = (string) $ecn->impact_assessment;
        $this->disposalPlan = (string) $ecn->disposal_plan;
        $this->disposalOwner = (string) $ecn->disposal_owner;
        $this->disposalDueDate = $ecn->disposal_due_date?->toDateString() ?? '';
        $this->effectiveMode = (string) ($ecn->effective_mode ?: EcnRecord::MODE_IMMEDIATE);
        $this->effectiveDate = $ecn->effective_date?->toDateString() ?? '';
        $this->effectiveBatch = (string) $ecn->effective_batch;
    }

    public function save(): void
    {
        $this->authorizeBom();

        if (in_array($this->ecn->status, [EcnRecord::EFFECTIVE, EcnRecord::REJECTED], true)) {
            $this->flash = '已生效/已驳回的变更单不可再编辑（审厂留痕要求）。';
            $this->flashTone = 'warn';

            return;
        }

        $this->validate([
            'impactAssessment' => 'nullable|string|max:2000',
            'disposalPlan' => 'nullable|string|max:2000',
            'disposalOwner' => 'nullable|string|max:60',
            'disposalDueDate' => 'nullable|date',
            'effectiveMode' => ['required', Rule::in([EcnRecord::MODE_IMMEDIATE, EcnRecord::MODE_DATE, EcnRecord::MODE_BATCH])],
            'effectiveDate' => ['nullable', 'date', Rule::requiredIf($this->effectiveMode === EcnRecord::MODE_DATE)],
            'effectiveBatch' => ['nullable', 'string', 'max:60', Rule::requiredIf($this->effectiveMode === EcnRecord::MODE_BATCH)],
        ], [], [
            'effectiveMode' => '生效方式',
            'effectiveDate' => '生效日期',
            'effectiveBatch' => '生效批次',
            'disposalDueDate' => '处置截止日',
        ]);

        $this->ecn->impact_assessment = $this->impactAssessment ?: null;
        $this->ecn->disposal_plan = $this->disposalPlan ?: null;
        $this->ecn->disposal_owner = $this->disposalOwner !== '' ? (int) $this->disposalOwner : null;
        $this->ecn->disposal_due_date = $this->disposalDueDate ?: null;
        $this->ecn->effective_mode = $this->effectiveMode;
        $this->ecn->effective_date = $this->effectiveMode === EcnRecord::MODE_DATE ? $this->effectiveDate : null;
        $this->ecn->effective_batch = $this->effectiveMode === EcnRecord::MODE_BATCH ? $this->effectiveBatch : null;
        $this->ecn->save();

        $this->flash = '影响评估与生效方式已保存。';
        $this->flashTone = 'ok';
    }

    public function submit(): void
    {
        $this->transition(EcnRecord::PENDING, '已提交审批。');
    }

    public function approve(): void
    {
        $this->transition(EcnRecord::APPROVED, '已批准，可执行生效。');
    }

    public function reject(): void
    {
        $this->transition(EcnRecord::REJECTED, '已驳回。');
    }

    public function effect(): void
    {
        $this->transition(EcnRecord::EFFECTIVE, '已生效：版本升版并生成只读快照。');
    }

    protected function transition(string $to, string $message): void
    {
        $this->authorizeBom();

        try {
            app(EcnService::class)->transition($this->ecn, $to, null, $this->decisionNote ?: null);
            $this->ecn->refresh()->load('project');
            $this->flash = $message;
            $this->flashTone = 'ok';
        } catch (Throwable $e) {
            $this->flash = '操作被拒绝：'.$e->getMessage();
            $this->flashTone = 'warn';
        }
    }

    public function render()
    {
        return view('electronics-bom::livewire.ecn.show', [
            'ecn' => $this->ecn,
            'project' => $this->ecn->project,
            'snapshot' => $this->ecn->snapshot_id ? BomSnapshot::query()->find($this->ecn->snapshot_id) : null,
            'canTransition' => [
                'pending' => app(EcnService::class)->canTransition($this->ecn, EcnRecord::PENDING),
                'approved' => app(EcnService::class)->canTransition($this->ecn, EcnRecord::APPROVED),
                'rejected' => app(EcnService::class)->canTransition($this->ecn, EcnRecord::REJECTED),
                'effective' => app(EcnService::class)->canTransition($this->ecn, EcnRecord::EFFECTIVE),
            ],
            'types' => EcnCenter::TYPES,
        ])->layout('electronics-bom::layouts.app', ['title' => '变更单 '.$this->ecn->id]);
    }
}