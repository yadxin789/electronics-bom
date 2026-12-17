<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Events\BomReleased;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomValidationService;
use ElectronicsBom\Services\SnapshotService;
use ElectronicsBom\Support\AuthorizesBomActions;
use Livewire\Attributes\On;
use Livewire\Component;

class ProjectEditor extends Component
{
    use AuthorizesBomActions;
    public BomProject $project;

    public function mount(int|BomProject $project): void
    {
        $this->project = $project instanceof BomProject
            ? $project
            : BomProject::findOrFail($project);
    }

    public function verify(): void
    {
        $this->authorizeBom();
        app(BomValidationService::class)->validate($this->project);
        $this->project->refresh();
    }

    public function publish(): void
    {
        $this->authorizeBom();
        if ($this->project->status !== BomProject::REVIEW) {
            session()->flash('ebom.error', '请先「提交评审」，评审通过后再发布。');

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

    /**
     * 阶段评审：草稿 → 评审中，要求 BOM 已验证。
     */
    public function submitReview(): void
    {
        $this->authorizeBom();
        if ($this->project->status !== BomProject::DRAFT) {
            session()->flash('ebom.error', '只有草稿状态的工程可以提交评审。');

            return;
        }

        try {
            app(BomValidationService::class)->assertCanPublish($this->project);
        } catch (\LogicException $exception) {
            session()->flash('ebom.error', $exception->getMessage());

            return;
        }

        $this->project->status = BomProject::REVIEW;
        $this->project->save();
        $this->project->refresh();
        $this->dispatch('ebom-project-updated');
        session()->flash('ebom.message', '已提交评审，待评审通过后发布');
    }

    /**
     * 评审驳回：评审中 → 草稿。
     */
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
        session()->flash('ebom.message', '评审已驳回，工程退回草稿');
    }

    public function snapshot(): void
    {
        $this->authorizeBom('bom.snapshot');
        app(SnapshotService::class)->create($this->project);
        session()->flash('ebom.message', '快照已生成');
    }

    /**
     * 子组件（ECN 生效、生效区间、发布等）改动工程后刷新页头版本/状态。
     */
    #[On('ebom-project-updated')]
    public function refreshProject(): void
    {
        $this->project->refresh();
    }

    public function render()
    {
        return view('electronics-bom::livewire.project-editor')->layout('electronics-bom::layouts.app', [
            'title' => $this->project->name,
        ]);
    }
}
