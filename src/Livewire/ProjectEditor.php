<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Events\BomReleased;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomValidationService;
use ElectronicsBom\Services\SnapshotService;
use Livewire\Component;

class ProjectEditor extends Component
{
    public BomProject $project;

    public function mount(int|BomProject $project): void
    {
        $this->project = $project instanceof BomProject
            ? $project
            : BomProject::findOrFail($project);
    }

    public function verify(): void
    {
        app(BomValidationService::class)->validate($this->project);
        $this->project->refresh();
    }

    public function publish(): void
    {
        app(BomValidationService::class)->assertCanPublish($this->project);
        $this->project->status = BomProject::RELEASED;
        $this->project->save();
        $this->project->refresh();

        $snapshot = app(SnapshotService::class)->create($this->project);
        event(new BomReleased(
            (int) $this->project->id,
            (int) $snapshot->id,
            (string) $this->project->version
        ));
    }

    public function snapshot(): void
    {
        app(SnapshotService::class)->create($this->project);
        session()->flash('ebom.message', '快照已生成');
    }

    public function render()
    {
        return view('electronics-bom::livewire.project-editor')->layout('electronics-bom::layouts.app', [
            'title' => $this->project->name,
        ]);
    }
}
