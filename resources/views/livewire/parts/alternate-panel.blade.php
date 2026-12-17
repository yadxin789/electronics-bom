<div class="ebom-panel">
    <h3>替代料组</h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    <select wire:model="materialId">
        <option value="">选择物料</option>
        @foreach ($materials as $material)
            <option value="{{ $material->id }}">{{ $material->part_number }} {{ $material->name }}</option>
        @endforeach
    </select>
    <select wire:model="level">
        <option value="full">完全兼容</option>
        <option value="limited">有限替代</option>
    </select>
    @if ($level === 'limited')
        <input wire:model="limitationNote" placeholder="限制备注（必填）" />
    @endif
    <button wire:click="add">添加替代料</button>
</div>
