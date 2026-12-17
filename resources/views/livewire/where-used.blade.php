<div class="ebom-card">
    <h1>物料反查</h1>
    <select wire:model.live="materialId">
        <option value="">选择物料</option>
        @foreach ($materials as $material)
            <option value="{{ $material->id }}">{{ $material->part_number }}</option>
        @endforeach
    </select>

    <table class="ebom-table">
        <thead><tr><th>工程</th><th>条目</th><th>层级路径</th><th>位号</th></tr></thead>
        <tbody>
        @forelse ($results as $result)
            <tr>
                <td>{{ $result['project'] }}</td>
                <td>{{ $result['item_id'] }}</td>
                <td>{{ $result['path'] }}</td>
                <td>{{ implode(',', $result['designators'] ?? []) }}</td>
            </tr>
        @empty
            <tr><td colspan="4">请选择物料</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
