<div class="ebom-card">
    <h1>BOM 健康检查</h1>
    <select wire:model.live="projectId">
        <option value="">选择工程</option>
        @foreach ($projects as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </select>
    <button wire:click="$refresh">检查</button>
    <button wire:click="download">导出问题清单</button>

    <table class="ebom-table">
        <thead><tr><th>级别</th><th>类别</th><th>说明</th></tr></thead>
        <tbody>
        @forelse ($issues as $issue)
            <tr><td>{{ $issue['severity'] }}</td><td>{{ $issue['category'] }}</td><td>{{ $issue['message'] }}</td></tr>
        @empty
            <tr><td colspan="3">暂无问题或未选择工程</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
