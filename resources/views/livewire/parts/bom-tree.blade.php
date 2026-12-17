<div class="ebom-panel">
    <h3>BOM 结构</h3>
    @forelse ($rows as $row)
        <div class="ebom-tree-node" style="margin-left: {{ $row['depth'] * 16 }}px">
            @if ($row['has_children'])
                <button wire:click="toggle({{ $row['item']->id }})">{{ $row['expanded'] ? '−' : '+' }}</button>
            @else
                <span style="display:inline-block;width:1.4em"></span>
            @endif
            <span>{{ $row['item']->material?->part_number ?? '未关联物料' }}</span>
            <small>{{ implode(',', $row['item']->designators ?? []) }}</small>
        </div>
    @empty
        <p>暂无条目。</p>
    @endforelse
</div>
