<div class="ebom-panel">
    <h3>条目编辑{{ $item ? '：'.$item->material?->part_number : '' }}</h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    @if (session('ebom.error')) <div class="ebom-error">{{ session('ebom.error') }}</div> @endif

    @if (! $item)
        <p>点击条目表的“编辑”选择要修改的条目。</p>
    @else
        <p>
            位号：{{ $designators ?: '—' }}｜料号：{{ $item->material?->part_number }}
            ｜名称：{{ $item->material?->name }}｜封装：{{ $item->material?->package }}
        </p>
        <label>
            数量
            <input type="number" step="any" wire:model.live="quantity" />
            @error('quantity') <small class="ebom-error">{{ $message }}</small> @enderror
        </label>

        <label>
            父项（用于多级 BOM 上卷）
            <select wire:model.live="parentId">
                <option value="">无父项（顶层）</option>
                @foreach ($parents as $parent)
                    <option value="{{ $parent->id }}">
                        {{ $parent->material?->part_number }} {{ $parent->material?->name }}
                        （{{ implode(',', (array) $parent->designators) }}）
                    </option>
                @endforeach
            </select>
        </label>

        @forelse ($descriptors as $field)
            <label>
                {{ $field['label'] }}
                @if ($field['type'] === 'select')
                    <select wire:model="fieldValues.{{ $field['fieldId'] }}">
                        @foreach ($field['options'] as $option)
                            <option value="{{ $option }}">{{ $option }}</option>
                        @endforeach
                    </select>
                @else
                    <input type="{{ $field['type'] === 'number' ? 'number' : 'text' }}"
                           wire:model="fieldValues.{{ $field['fieldId'] }}"
                           @if ($field['hint']) title="{{ $field['hint'] }}" @endif />
                @endif
                @if ($field['unit']) <small>{{ $field['unit'] }}</small> @endif
            </label>
        @empty
            <p>该物料品类未定义参数模板。</p>
        @endforelse

        <button wire:click="save">保存条目</button>
    @endif
</div>
