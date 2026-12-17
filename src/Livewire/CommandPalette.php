<?php

namespace ElectronicsBom\Livewire;

use ElectronicsBom\Services\MaterialSearchService;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Ctrl+K 命令面板：搜物料 + 跳转主要页面，键盘全程可用。
 */
class CommandPalette extends Component
{
    public bool $open = false;

    public string $q = '';

    public int $cursor = 0;

    /** @var array<int,array{label:string,url:string,hint:string}> */
    public array $commands = [];

    public function mount(): void
    {
        $this->commands = $this->defaultCommands();
    }

    protected function defaultCommands(): array
    {
        return [
            ['label' => '新建物料', 'url' => route('ebom.materials.create'), 'hint' => '物料'],
            ['label' => '物料列表', 'url' => route('ebom.materials.index'), 'hint' => '物料'],
            ['label' => 'BOM 工程列表', 'url' => route('ebom.projects.index'), 'hint' => 'BOM'],
            ['label' => '文件中心', 'url' => route('ebom.documents.index'), 'hint' => '文档'],
            ['label' => '物料分类', 'url' => route('ebom.categories.index'), 'hint' => '设置'],
            ['label' => '编码规则', 'url' => route('ebom.settings.coding'), 'hint' => '设置'],
            ['label' => '全局搜索', 'url' => route('ebom.search'), 'hint' => '搜索'],
        ];
    }

    #[On('palette-open')]
    public function openPalette(): void
    {
        $this->open = true;
        $this->cursor = 0;
    }

    public function open(): void
    {
        $this->openPalette();
    }

    public function close(): void
    {
        $this->open = false;
        $this->q = '';
        $this->cursor = 0;
    }

    public function updatedQ(): void
    {
        $this->cursor = 0;
    }

    public function move(int $delta): void
    {
        $total = count($this->matchingCommands()) + count($this->materialResults());
        $this->cursor = max(0, min($total - 1, $this->cursor + $delta));
    }

    /** 回车：0..n 命中命令，之后是物料。 */
    public function choose(): void
    {
        $commands = $this->matchingCommands();
        $materials = $this->materialResults();

        if ($this->cursor < count($commands)) {
            $this->redirect($commands[$this->cursor]['url']);

            return;
        }

        $index = $this->cursor - count($commands);

        if (isset($materials[$index])) {
            $this->redirectRoute('ebom.materials.show', ['material' => $materials[$index]['id']]);
        }
    }

    /** @return array<int,array{label:string,url:string,hint:string}> */
    protected function matchingCommands(): array
    {
        $keyword = trim($this->q);

        if ($keyword === '') {
            return array_slice($this->commands, 0, 5);
        }

        return array_values(array_filter(
            $this->commands,
            fn (array $command): bool => mb_stripos($command['label'], $keyword) !== false
                || mb_stripos($command['hint'], $keyword) !== false
        ));
    }

    /** @return array<int,array<string,mixed>> */
    protected function materialResults(): array
    {
        if (mb_strlen(trim($this->q)) < 1) {
            return [];
        }

        return app(MaterialSearchService::class)->search($this->q, [], 6)['materials'];
    }

    public function render()
    {
        return view('electronics-bom::livewire.command-palette', [
            'commands' => $this->matchingCommands(),
            'materials' => $this->materialResults(),
        ]);
    }
}