<div class="ebom-panel">
    <h3>阶梯报价</h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    <select wire:model="materialId">
        <option value="">选择物料</option>
        @foreach ($materials as $material)
            <option value="{{ $material->id }}">{{ $material->part_number }}</option>
        @endforeach
    </select>
    <input wire:model="moq" type="number" step="any" placeholder="MOQ" />
    <input wire:model="unitPrice" type="number" step="any" placeholder="单价" />
    <input wire:model="leadTime" type="number" placeholder="交期(天)" />
    <button wire:click="add">添加阶梯</button>

    <table class="ebom-table">
        @foreach ($tiers as $tier)
            <tr><td>{{ $tier->moq }}</td><td>{{ $tier->unit_price }}</td><td>{{ $tier->currency }}</td></tr>
        @endforeach
    </table>
</div>
