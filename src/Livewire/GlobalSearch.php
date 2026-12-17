<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Services\MaterialSearchService;
use Livewire\Component;

class GlobalSearch extends Component
{
    public string $q = '';

    public function mount(): void
    {
        $this->q = trim((string) request('q', ''));

        if ($this->q !== '') {
            app(MaterialSearchService::class)->log($this->q);
        }
    }

    public function updatedQ(): void
    {
        // 输入即筛，无需额外动作；日志在提交搜索时写入
    }

    public function search(): void
    {
        if (trim($this->q) !== '') {
            app(MaterialSearchService::class)->log($this->q);
        }
    }

    public function render()
    {
        $service = app(MaterialSearchService::class);
        $results = $service->search($this->q, [], 30);

        return view('electronics-bom::livewire.global-search', [
            'results' => $results,
            'recent' => $service->recent(),
        ])->layout('electronics-bom::layouts.app', ['title' => '搜索']);
    }
}