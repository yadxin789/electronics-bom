<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\EcnRecord;
use ElectronicsBom\Services\EcnService;
use Livewire\Component;

class EcnTimeline extends Component
{
    public int $projectId;

    public function mount(int $projectId): void
    {
        $this->projectId = $projectId;
    }

    public function approve(int $ecnId): void
    {
        $ecn = EcnRecord::findOrFail($ecnId);
        app(EcnService::class)->approve($ecn, true);
    }

    public function render()
    {
        return view('electronics-bom::livewire.parts.ecn-timeline', [
            'ecns' => EcnRecord::where('project_id', $this->projectId)->latest()->limit(20)->get(),
        ]);
    }
}
