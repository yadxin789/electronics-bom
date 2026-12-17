<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Services\EcnService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Component;

class EcnTimeline extends Component
{
    use AuthorizesBomActions;

    /** 可发起的变更类型（下拉与校验共用） */
    public const TYPES = [
        'item_change' => '条目变更',
        'material_change' => '物料更换',
        'quantity_change' => '用量调整',
        'alternate_change' => '替代方案',
    ];

    public int $projectId;

    /** 手工变更申请：类型、内容、原因 */
    public string $changeType = 'item_change';

    public string $content = '';

    public string $reason = '';

    /** 生效方式：立即生效 / 指定日期生效 */
    public string $effectiveMode = EcnRecord::MODE_IMMEDIATE;

    public string $effectiveDate = '';

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function request(): void
    {
        $this->authorizeBom();
        $this->content = trim($this->content);
        $this->reason = trim($this->reason);

        $this->validate([
            'changeType' => ['required', 'string', Rule::in(array_keys(self::TYPES))],
            'content' => 'required|string|max:500',
            'effectiveMode' => ['required', Rule::in([EcnRecord::MODE_IMMEDIATE, EcnRecord::MODE_DATE])],
            'effectiveDate' => ['nullable', 'date', Rule::requiredIf($this->effectiveMode === EcnRecord::MODE_DATE)],
        ], [], [
            'changeType' => '变更类型',
            'content' => '变更内容',
            'effectiveMode' => '生效方式',
            'effectiveDate' => '生效日期',
        ]);

        $project = BomProject::findOrFail($this->projectId);

        EcnRecord::create([
            'project_id' => $project->id,
            'change_type' => trim($this->changeType),
            'content' => trim($this->content),
            'reason' => $this->reason !== '' ? trim($this->reason) : null,
            'actor_id' => Auth::id(),
            'status' => EcnRecord::PENDING,
            'effective_mode' => $this->effectiveMode,
            'effective_date' => $this->effectiveMode === EcnRecord::MODE_DATE ? $this->effectiveDate : null,
            'affected_version' => $project->version,
        ]);

        $this->reset('content', 'reason', 'effectiveDate');
        $this->effectiveMode = EcnRecord::MODE_IMMEDIATE;
        session()->flash('ebom.message', '变更申请已提交，待批准');
    }

    public function approve(int $ecnId): void
    {
        $this->authorizeBom();
        $ecn = EcnRecord::findOrFail($ecnId);
        app(EcnService::class)->approve($ecn, true);
        session()->flash('ebom.message', 'ECN 已批准，可标记生效');
    }

    /**
     * 驳回变更申请：只对待批准记录（ECN 不可删除，驳回是唯一的关闭方式）。
     */
    public function reject(int $ecnId): void
    {
        $this->authorizeBom();
        $ecn = EcnRecord::findOrFail($ecnId);

        if ($ecn->status !== EcnRecord::PENDING) {
            session()->flash('ebom.error', '只有待批准的 ECN 才能驳回。');

            return;
        }

        app(EcnService::class)->approve($ecn, false);
        session()->flash('ebom.message', 'ECN 已驳回');
    }

    public function markEffective(int $ecnId): void
    {
        $this->authorizeBom();
        $ecn = EcnRecord::findOrFail($ecnId);

        if ($ecn->status !== EcnRecord::APPROVED) {
            session()->flash('ebom.error', '只有已批准的 ECN 才能生效。');

            return;
        }

        app(EcnService::class)->markEffective($ecn);
        $this->reset('changeType', 'content', 'reason', 'effectiveDate');
        $this->effectiveMode = EcnRecord::MODE_IMMEDIATE;
        $this->dispatch('ebom-project-updated');
        session()->flash('ebom.message', 'ECN 已生效，工程版本已升版');
    }

    public function render()
    {
        return view('electronics-bom::livewire.parts.ecn-timeline', [
            'ecns' => EcnRecord::where('project_id', $this->projectId)->latest()->limit(20)->get(),
            'version' => BomProject::whereKey($this->projectId)->value('version'),
        ]);
    }
}
