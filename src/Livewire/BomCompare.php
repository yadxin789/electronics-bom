<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Models\BomSnapshot;
use ElectronicsBom\Services\BomCompareService;
use Livewire\Component;

class BomCompare extends Component
{
    public ?int $fromId = null;

    public ?int $toId = null;

    public function diff(): array
    {
        if (! $this->fromId || ! $this->toId || $this->fromId === $this->toId) {
            return [];
        }

        return app(BomCompareService::class)->compare(
            BomSnapshot::findOrFail($this->fromId),
            BomSnapshot::findOrFail($this->toId)
        );
    }

    public function render()
    {
        $snapshots = BomSnapshot::latest()->get();

        return view('electronics-bom::livewire.compare-panel', [
            'snapshots' => $snapshots,
            'diff' => $this->diff(),
        ])->layout('electronics-bom::layouts.app', ['title' => '版本对比']);
    }
}
