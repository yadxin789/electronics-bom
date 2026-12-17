<div class="ebom-card">
    <h1>BOM 导入</h1>
    <select wire:model="projectId">
        <option value="">选择工程</option>
        @foreach ($projects as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </select>
    <textarea wire:model="content" rows="10" placeholder='[{"part_number":"R1","name":"电阻","quantity":2,"designators":"R1,R2"}]'></textarea>
    <button wire:click="import" @disabled(! $projectId)>导入</button>

    @if ($result)
        <p>成功导入 {{ $result['imported'] ?? 0 }} 行</p>
        @foreach (($result['errors'] ?? []) as $error)
            <div class="ebom-error">{{ $error }}</div>
        @endforeach
    @endif
</div>
