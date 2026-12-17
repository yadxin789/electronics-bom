<div class="ebom-panel">
    <h3>ECN 变更记录</h3>
    <table class="ebom-table">
        <thead><tr><th>时间</th><th>类型</th><th>内容</th><th>状态</th><th></th></tr></thead>
        <tbody>
        @forelse ($ecns as $ecn)
            <tr>
                <td>{{ $ecn->created_at?->format('Y-m-d H:i') }}</td>
                <td>{{ $ecn->change_type }}</td>
                <td>{{ $ecn->content }}</td>
                <td>{{ $ecn->status }}</td>
                <td>@if ($ecn->status === 'pending') <button wire:click="approve({{ $ecn->id }})">批准</button> @endif</td>
            </tr>
        @empty
            <tr><td colspan="5">暂无变更记录</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
