<div class="ebom-panel">
    <h3>BOM 结构</h3>
    @foreach ($tree as $parentId => $items)
        @foreach ($items as $item)
            <div class="ebom-tree-node" style="margin-left: {{ count(explode('/', (string) $item->path)) * 12 }}px">
                @if ($item->children()->exists())
                    <button wire:click="toggle({{ $item->id }})">{{ $this->open[$item->id] ?? false ? '−' : '+' }}</button>
                @endif
                <span>{{ $item->material?->part_number ?? '未关联物料' }}</span>
                <small>{{ implode(',', $item->designators ?? []) }}</small>
            </div>
        @endforeach
    @endforeach
</div>
