<div class="ebom-panel">
    <h3>替代料组</h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif

    <label>主物料
        <select wire:model.live="mainMaterialId">
            <option value="">选择主物料</option>
            @foreach ($materials as $material)
                <option value="{{ $material->id }}">{{ $material->part_number }} {{ $material->name }}</option>
            @endforeach
        </select>
    </label>

    <label>替代物料
        <select wire:model.live="materialId">
            <option value="">选择替代物料</option>
            @foreach ($materials as $material)
                @if ((int) $material->id !== (int) $mainMaterialId)
                    <option value="{{ $material->id }}">{{ $material->part_number }} {{ $material->name }}</option>
                @endif
            @endforeach
        </select>
    </label>

    <label>替代级别
        <select wire:model.live="level">
            <option value="full">完全兼容</option>
            <option value="limited">有限替代</option>
        </select>
    </label>

    @if ($level === 'limited')
        <input wire:model="limitationNote" placeholder="限制备注（必填，如温度/批次限制）" />
        @error('limitationNote') <div class="ebom-error">{{ $message }}</div> @enderror
    @endif

    @error('mainMaterialId') <div class="ebom-error">{{ $message }}</div> @enderror
    @error('materialId') <div class="ebom-error">{{ $message }}</div> @enderror

    <button wire:click="add" @disabled(! $mainMaterialId || ! $materialId)>添加替代料</button>

    <table>
        <thead>
            <tr><th>主物料</th><th>替代物料</th><th>级别</th><th>限制备注</th><th></th></tr>
        </thead>
        <tbody>
            @forelse ($groups as $group)
                @forelse ($group->items as $item)
                    <tr>
                        <td>{{ $group->material?->part_number }}</td>
                        <td>{{ $item->material?->part_number }} {{ $item->material?->name }}</td>
                        <td>{{ $item->level === 'full' ? '完全兼容' : '有限替代' }}</td>
                        <td>{{ $item->limitation_note ?: '—' }}</td>
                        <td>
                            <button wire:click="switchTo({{ $item->id }})">切换</button>
                            <button wire:click="remove({{ $item->id }})">移除</button>
                        </td>
                    </tr>
                @empty
                @endforelse
            @empty
                <tr><td colspan="5">暂无替代料组</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
