<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomProject;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ProjectList extends Component
{
    public string $name = '';

    public string $version = '1.0.0';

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

    public function render()
    {
        return view('electronics-bom::livewire.project-list', [
            'projects' => BomProject::query()->latest()->get(),
        ])->layout('electronics-bom::layouts.app', ['title' => 'BOM 工程']);
    }
}
