<div class="ebom-panel">
    <h3>阶梯报价</h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif

    <label>物料
        <select wire:model.live="materialId">
            <option value="">选择物料</option>
            @foreach ($materials as $material)
                <option value="{{ $material->id }}">{{ $material->part_number }} {{ $material->name }}</option>
            @endforeach
        </select>
    </label>

    @if ($materialId)
        <fieldset>
            <legend>供应商料号（SPN）</legend>
            <select wire:model.live="supplierId">
                <option value="">选择供应商</option>
                @foreach ($suppliers as $supplier)
                    <option value="{{ $supplier->id }}">{{ $supplier->name }}</option>
                @endforeach
            </select>
            <input wire:model.live="newSupplierName" placeholder="或新建供应商名称" />
            <button wire:click="createSupplier" @disabled(trim($newSupplierName) === '')>新建供应商</button>
            @error('newSupplierName') <div class="ebom-error">{{ $message }}</div> @enderror
            <input wire:model.live="spn" placeholder="供应商料号 SPN" />
            <button wire:click="bindSupplierPart" @disabled(! $supplierId || trim($spn) === '')>绑定料号</button>
            @error('spn') <div class="ebom-error">{{ $message }}</div> @enderror
            @error('supplierId') <div class="ebom-error">{{ $message }}</div> @enderror
        </fieldset>

        <label>报价归属
            <select wire:model.live="supplierPartId">
                <option value="">通用报价（不绑定供应商）</option>
                @foreach ($supplierParts as $part)
                    <option value="{{ $part->id }}">{{ $part->supplier?->name }} · {{ $part->spn }}</option>
                @endforeach
            </select>
        </label>

        <input wire:model="moq" type="number" step="any" placeholder="MOQ 最小起订量" />
        <input wire:model="unitPrice" type="number" step="any" placeholder="单价（元）" />
        <input wire:model="leadTime" type="number" placeholder="交期(天)" />
        <select wire:model="currency">
            <option value="CNY">CNY</option>
            <option value="USD">USD</option>
        </select>
        <button wire:click="add">保存阶梯价</button>

        <label>目标采购数量
            <input wire:model.live="targetQty" type="number" step="any" />
        </label>
        @if ($tiers->isEmpty())
            <div class="ebom-muted">该物料暂无阶梯价</div>
        @elseif ($belowMoq)
            <div class="ebom-warn">未达最小档，按首档 {{ $matchedTier?->unit_price }} {{ $matchedTier?->currency }} 计价</div>
        @else
            <div class="ebom-ok">命中：MOQ {{ $matchedTier?->moq }} / 单价 {{ $matchedTier?->unit_price }} {{ $matchedTier?->currency }}</div>
        @endif

        <table class="ebom-table">
            <thead><tr><th>MOQ</th><th>单价</th><th>币种</th><th>交期</th><th>供应商 / SPN</th></tr></thead>
            <tbody>
                @forelse ($tiers as $tier)
                    <tr>
                        <td>{{ rtrim(rtrim(number_format((float) $tier->moq, 4, '.', ''), '0'), '.') }}</td>
                        <td>{{ $tier->unit_price }}</td>
                        <td>{{ $tier->currency }}</td>
                        <td>{{ $tier->lead_time_days ?? '—' }}</td>
                        <td>{{ $tier->supplierPart ? ($tier->supplierPart->supplier?->name.' · '.$tier->supplierPart->spn) : '通用' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">—</td></tr>
                @endforelse
            </tbody>
        </table>

        @if ($comparison->isNotEmpty())
            <h4>供应商比价（目标数量 {{ rtrim(rtrim(number_format($targetQty, 4, '.', ''), '0'), '.') }}）</h4>
            <table class="ebom-table">
                <thead><tr><th>供应商 / SPN</th><th>命中 MOQ</th><th>单价</th><th>合计成本</th></tr></thead>
                <tbody>
                    @foreach ($comparison as $row)
                        <tr>
                            <td>{{ $row['label'] }}</td>
                            <td>{{ $row['tier']?->moq ?? '—' }}{{ $row['below_moq'] ? '（未达最小档）' : '' }}</td>
                            <td>{{ $row['tier']?->unit_price ?? '—' }}</td>
                            <td>{{ $row['cost'] === null ? '—' : number_format($row['cost'], 2).' '.$row['currency'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @endif
</div>
