<div class="ebom-panel">
    <h3>MPN 与制造商</h3>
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
            <legend>制造商</legend>
            <select wire:model.live="manufacturerId">
                <option value="">未指定</option>
                @foreach ($manufacturers as $manufacturer)
                    <option value="{{ $manufacturer->id }}">{{ $manufacturer->name }}</option>
                @endforeach
            </select>
            <input wire:model.live="newManufacturerName" placeholder="或新建制造商名称" />
            <button wire:click="createManufacturer" @disabled(trim($newManufacturerName) === '')>新建制造商</button>
            @error('newManufacturerName') <div class="ebom-error">{{ $message }}</div> @enderror
        </fieldset>

        <label>MPN
            <input wire:model.live="mpn" placeholder="制造商料号，如 IRF3205PBF" />
        </label>
        @error('mpn') <div class="ebom-error">{{ $message }}</div> @enderror
        @error('materialId') <div class="ebom-error">{{ $message }}</div> @enderror

        <button wire:click="add" @disabled(trim($mpn) === '')>保存 MPN</button>

        <table class="ebom-table">
            <thead><tr><th>MPN</th><th>制造商</th><th></th></tr></thead>
            <tbody>
                @forelse ($mpns as $row)
                    <tr>
                        <td>{{ $row->mpn }}</td>
                        <td>{{ $row->manufacturer?->name ?? '—' }}</td>
                        <td><button wire:click="remove({{ $row->id }})">移除</button></td>
                    </tr>
                @empty
                    <tr><td colspan="3">该物料暂无 MPN</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</div>
