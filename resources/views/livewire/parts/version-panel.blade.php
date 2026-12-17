<div class="ebom-panel">
    <h3>生效区间与版本<span class="ebom-muted">（当前 {{ $project->version }} · {{ $locked ? '已发布只读' : '草稿可编辑' }}）</span></h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    @if (session('ebom.error')) <div class="ebom-error">{{ session('ebom.error') }}</div> @endif

    <fieldset>
        <legend>生效区间</legend>
        <label>生效起始日 <input type="date" wire:model.live="effectiveFrom" /></label>
        <label>生效截止日 <input type="date" wire:model.live="effectiveTo" /></label>
        <button wire:click="save">保存生效区间</button>
        @error('effectiveFrom') <div class="ebom-error">{{ $message }}</div> @enderror
        @error('effectiveTo') <div class="ebom-error">{{ $message }}</div> @enderror
        @if ($locked)
            <p class="ebom-muted">已发布版本的生效起始日已锁定，结束日期可提前关闭；变更内容请走 ECN 升版。</p>
        @endif
    </fieldset>

    <table class="ebom-table">
        <thead>
        <tr><th>发布版本</th><th>快照标识</th><th>校验和</th><th>发布时间</th><th>生效截止</th><th>状态</th></tr>
        </thead>
        <tbody>
        @forelse ($versions as $row)
            <tr>
                <td>{{ $row['version'] }}</td>
                <td>{{ $row['snapshot_version'] }}</td>
                <td>{{ $row['checksum'] }}</td>
                <td>{{ $row['released_at'] }}</td>
                <td>{{ $row['effective_to'] ?? '至今' }}</td>
                <td>{{ $row['readonly'] ? '只读锁定' : '可编辑' }}</td>
            </tr>
        @empty
            <tr><td colspan="6">暂无发布快照</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
