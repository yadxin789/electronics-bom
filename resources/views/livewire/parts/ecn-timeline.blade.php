<div class="ebom-panel">
    <h3>ECN 变更记录<span class="ebom-muted">（当前版本 {{ $version }}）</span></h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    @if (session('ebom.error')) <div class="ebom-error">{{ session('ebom.error') }}</div> @endif

    <fieldset>
        <legend>发起变更申请</legend>
        <select wire:model.live="changeType">
            @foreach (\ElectronicsBom\Livewire\EcnTimeline::TYPES as $value => $label)
                <option value="{{ $value }}">{{ __('electronics-bom::bom.ecn_type.'.$value) }}</option>
            @endforeach
        </select>
        <input wire:model.live="content" placeholder="变更内容（必填）" />
        <input wire:model="reason" placeholder="变更原因（选填）" />
        <select wire:model.live="effectiveMode">
            <option value="immediate">立即生效</option>
            <option value="date">指定日期生效</option>
        </select>
        @if ($effectiveMode === 'date')
            <input type="date" wire:model.live="effectiveDate" />
        @endif
        <button wire:click="request" @disabled(trim($content) === '' || ($effectiveMode === 'date' && $effectiveDate === ''))>提交申请</button>
        @error('content') <div class="ebom-error">{{ $message }}</div> @enderror
    </fieldset>

    <table class="ebom-table">
        <thead><tr><th>时间</th><th>类型</th><th>内容</th><th>状态</th><th>生效</th><th>版本</th><th></th></tr></thead>
        <tbody>
        @forelse ($ecns as $ecn)
            <tr>
                <td>{{ $ecn->created_at?->format('Y-m-d H:i') }}</td>
                <td>{{ trans()->has($typeKey = 'electronics-bom::bom.ecn_type.'.$ecn->change_type) ? __($typeKey) : $ecn->change_type }}</td>
                <td>{{ $ecn->content }}</td>
                <td>{{ trans()->has($statusKey = 'electronics-bom::bom.ecn_status.'.$ecn->status) ? __($statusKey) : $ecn->status }}</td>
                <td>{{ $ecn->effective_mode === 'date' ? ($ecn->effective_date?->format('Y-m-d') ?? '待定') : '立即' }}</td>
                <td>{{ $ecn->affected_version }}</td>
                <td>
                    @if ($ecn->status === 'pending')
                        <button wire:click="approve({{ $ecn->id }})">批准</button>
                        <button wire:click="reject({{ $ecn->id }})">驳回</button>
                    @elseif ($ecn->status === 'approved')
                        <button wire:click="markEffective({{ $ecn->id }})">标记生效</button>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7">暂无变更记录</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
