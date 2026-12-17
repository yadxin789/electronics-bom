<div class="ebom-panel">
    <h3>BOM 条目</h3>
    <table class="ebom-table">
        <thead>
        <tr><th>位号</th><th>料号</th><th>名称</th><th>封装</th><th>数量</th><th>标记</th><th></th></tr>
        </thead>
        <tbody>
        @forelse ($items as $item)
            <tr>
                <td>{{ implode(',', $item->designators ?? []) }}</td>
                <td>{{ $item->material?->part_number }}</td>
                <td>{{ $item->material?->name }}</td>
                <td>{{ $item->material?->package }}</td>
                <td>{{ $item->quantity }}</td>
                <td>{{ implode(',', $item->flags ?? []) }}</td>
                <td><button wire:click="select({{ $item->id }})">编辑</button></td>
            </tr>
        @empty
            <tr><td colspan="7">暂无条目，请先导入 BOM</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
