<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Services\BomRowsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProjectList extends Component
{
    public string $name = '';

    public string $version = '1.0.0';

    public string $keyword = '';

    public string $status = '';

    public bool $showCreate = false;

    public function create(): void
    {
        $this->validate(['name' => 'required|string|max:120', 'version' => 'required|string|max:30']);

        $project = BomProject::create([
            'name' => $this->name,
            'version' => $this->version,
            'owner_id' => Auth::id(),
            'status' => BomProject::DRAFT,
        ]);

        $this->redirectRoute('ebom.projects.edit', ['project' => $project->id]);
    }

    public function toggleCreate(): void
    {
        $this->showCreate = ! $this->showCreate;
    }

    public function render()
    {
        $query = BomProject::query()->withCount('items')->latest();

        if (trim($this->keyword) !== '') {
            $query->where('name', 'like', '%'.trim($this->keyword).'%');
        }

        if ($this->status !== '') {
            $query->where('status', $this->status);
        }

        $projects = $query->get();
        $rows = app(BomRowsService::class);
        $costs = [];

        foreach ($projects as $project) {
            $costs[$project->id] = $rows->summary($project);
        }

        return view('electronics-bom::livewire.project-list', [
            'projects' => $projects,
            'costs' => $costs,
            'draftCount' => BomProject::query()->where('status', BomProject::DRAFT)->count(),
            'reviewCount' => BomProject::query()->where('status', BomProject::REVIEW)->count(),
            'releasedCount' => BomProject::query()->where('status', BomProject::RELEASED)->count(),
        ])->layout('electronics-bom::layouts.app', ['title' => 'BOM 工程']);
    }
}