<div class="ebom-card">
    <h1>{{ $project->name }} <small>{{ $project->version }}</small></h1>
    <p>状态：{{ __('electronics-bom::bom.status.'.$project->status) }}｜验证：{{ __($project->validated ? 'electronics-bom::bom.validation.validated' : 'electronics-bom::bom.validation.unvalidated') }}｜版本：{{ $project->version }}{{ $project->effective_from ? '｜生效自 '.$project->effective_from : '' }}{{ $project->effective_to ? ' 至 '.$project->effective_to : '' }}</p>

    <div class="ebom-toolbar">
        <button wire:click="verify">验证 BOM</button>
        @if ($project->status === \ElectronicsBom\Models\BomProject::DRAFT)
            <button wire:click="submitReview">提交评审</button>
        @endif
        @if ($project->status === \ElectronicsBom\Models\BomProject::REVIEW)
            <button wire:click="publish">评审通过并发布</button>
            <button wire:click="rejectReview">驳回评审</button>
        @endif
        <button wire:click="snapshot">生成快照</button>
    </div>

    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    @if (session('ebom.error')) <div class="ebom-error">{{ session('ebom.error') }}</div> @endif

    <div class="ebom-grid">
        <div>@livewire('ebom-bom-tree', ['projectId' => $project->id])</div>
        @if (config('electronics-bom.features.material_library'))
            <div>@livewire('ebom-category-tree')</div>
        @endif
    </div>

    @livewire('ebom-item-table', ['projectId' => $project->id])
    @livewire('ebom-version-panel', ['projectId' => $project->id])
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
