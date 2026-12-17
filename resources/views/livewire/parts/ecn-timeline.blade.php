<div class="ebom-panel">
    <h3>ECN 变更记录<span class="ebom-muted">（当前版本 {{ $version }}）</span></h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    @if (session('ebom.error')) <div class="ebom-error">{{ session('ebom.error') }}</div> @endif

    <fieldset>
        <legend>发起变更申请</legend>
        <select wire:model.live="changeType">
            @foreach (\ElectronicsBom\Livewire\EcnTimeline::TYPES as $value => $label)
                <option value="{{ $value }}">{{ $label }}</option>
            @endforeach
        </select>
        <input wire:model.live="content" placeholder="变更内容（必填）" />
        <input wire:model="reason" placeholder="变更原因（选填）" />
        <button wire:click="request" @disabled(trim($content) === '')>提交申请</button>
        @error('content') <div class="ebom-error">{{ $message }}</div> @enderror
    </fieldset>

    <table class="ebom-table">
        <thead><tr><th>时间</th><th>类型</th><th>内容</th><th>状态</th><th>版本</th><th></th></tr></thead>
        <tbody>
        @forelse ($ecns as $ecn)
            <tr>
                <td>{{ $ecn->created_at?->format('Y-m-d H:i') }}</td>
                <td>{{ \ElectronicsBom\Livewire\EcnTimeline::TYPES[$ecn->change_type] ?? $ecn->change_type }}</td>
                <td>{{ $ecn->content }}</td>
                <td>{{ $ecn->status }}</td>
                <td>{{ $ecn->affected_version }}</td>
                <td>
                    @if ($ecn->status === 'pending')
                        <button wire:click="approve({{ $ecn->id }})">批准</button>
                    @elseif ($ecn->status === 'approved')
                        <button wire:click="markEffective({{ $ecn->id }})">标记生效</button>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6">暂无变更记录</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
