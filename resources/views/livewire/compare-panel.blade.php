<div class="ebom-card">
    <h1>快照版本对比</h1>
    <select wire:model="fromId">
        <option value="">基准版本</option>
        @foreach ($snapshots as $snapshot)
            <option value="{{ $snapshot->id }}">{{ $snapshot->version }}</option>
        @endforeach
    </select>
    <select wire:model="toId">
        <option value="">对比版本</option>
        @foreach ($snapshots as $snapshot)
            <option value="{{ $snapshot->id }}">{{ $snapshot->version }}</option>
        @endforeach
    </select>
    <button wire:click="$refresh">对比</button>

    <div class="ebom-grid">
        <div>新增：{{ count($diff['added'] ?? []) }}</div>
        <div>删除：{{ count($diff['removed'] ?? []) }}</div>
        <div>参数变更：{{ count($diff['changed'] ?? []) }}</div>
        <div>成本变化：{{ count($diff['cost_changed'] ?? []) }}</div>
    </div>

    @foreach (($diff['changed'] ?? []) as $change)
        <div class="ebom-row">条目 {{ $change['item_id'] }}：{{ $change['field'] }} {{ $change['from'] }} → {{ $change['to'] }}</div>
    @endforeach
</div>
