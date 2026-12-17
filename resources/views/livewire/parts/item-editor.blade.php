<div class="ebom-panel">
    <h3>物料参数编辑</h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif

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
        <p>请选择物料品类。</p>
    @endforelse

    @if ($descriptors) <button wire:click="save">保存参数</button> @endif
</div>
