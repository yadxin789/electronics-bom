<div class="ebom-card">
    <h1>BOM 导入</h1>
    <select wire:model.live="projectId">
        <option value="">选择工程</option>
        @foreach ($projects as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </select>

    <div class="ebom-toolbar">
        <input type="file" wire:model="file" accept=".xlsx,.xls,.csv" />
        <small>支持 .xlsx / .csv（≤ 5 MB，≤ 5000 行；.xls / .ods 请先另存为 .xlsx）：首行表头为 位号、料号、名称、封装、数量、品类（或 designators/part_number/name/package/quantity/category_key）</small>
    </div>

    <p>或粘贴 JSON 行数组：</p>
    <textarea wire:model="content" rows="10" placeholder='[{"part_number":"R1","name":"电阻","quantity":2,"designators":"R1,R2"}]'></textarea>

    <button wire:click="import" @disabled(! $projectId)>导入</button>

    @if ($result)
        <p>成功导入 {{ $result['imported'] ?? 0 }} 行，失败 {{ count($result['errors'] ?? []) }} 行</p>
        @foreach (($result['errors'] ?? []) as $error)
            <div class="ebom-error">{{ $error }}</div>
        @endforeach
    @endif
</div>
