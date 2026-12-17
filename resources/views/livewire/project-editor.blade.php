<div class="ebom-card">
    <h1>{{ $project->name }} <small>{{ $project->version }}</small></h1>
    <p>状态：{{ $project->status }}｜验证：{{ $project->validated ? '已验证' : '未验证' }}</p>

    <div class="ebom-toolbar">
        <button wire:click="verify">验证 BOM</button>
        <button wire:click="publish">发布</button>
        <button wire:click="snapshot">生成快照</button>
    </div>

    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif

    <div class="ebom-grid">
        <div>@livewire('ebom-bom-tree', ['projectId' => $project->id])</div>
        @if (config('electronics-bom.features.material_library'))
            <div>@livewire('ebom-category-tree')</div>
        @endif
    </div>

    @livewire('ebom-item-table', ['projectId' => $project->id])
    <div>@livewire('ebom-item-editor')</div>
    @if (config('electronics-bom.features.alternates'))
        @livewire('ebom-alternate-panel', ['projectId' => $project->id])
    @endif
    @if (config('electronics-bom.features.quotes'))
        @livewire('ebom-quote-panel', ['projectId' => $project->id])
    @endif
    @if (config('electronics-bom.features.material_library'))
        @livewire('ebom-mpn-panel', ['projectId' => $project->id])
    @endif
    @if (config('electronics-bom.features.ecn'))
        @livewire('ebom-ecn-timeline', ['projectId' => $project->id])
    @endif
    @if (config('electronics-bom.features.specs'))
        @livewire('ebom-attachment-panel', ['attachableType' => 'BomProject', 'attachableId' => $project->id])
    @endif
</div>
