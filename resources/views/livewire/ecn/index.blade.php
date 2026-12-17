<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>变更管理（ECN）</h1>
            <p class="ebom-muted">待批准 {{ $counts['pending'] }} · 已批准待生效 {{ $counts['approved'] }} · 累计生效 {{ $counts['effective'] }}；ECN 只可追加，不可删除</p>
        </div>
    </div>

    @if ($flash)
        <div class="ebom-alert {{ $flashTone === 'warn' ? 'ebom-alert-warn' : 'ebom-alert-ok' }}">{{ $flash }}</div>
    @endif

    <section class="ebom-card ebom-table-card">
        <div class="ebom-toolbar">
            <input type="search" class="ebom-input ebom-input-search" placeholder="搜变更内容 / 原因 / 影响评估" wire:model.live.debounce.300ms="keyword">
            <select class="ebom-select" wire:model.live="status">
                <option value="">全部状态</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select class="ebom-select" wire:model.live="type">
                <option value="">全部类型</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select class="ebom-select" wire:model.live="projectId">
                <option value="">全部工程</option>
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}">{{ $project->name }} {{ $project->version }}</option>
                @endforeach
            </select>
            <select class="ebom-select" wire:model.live="due">
                <option value="">处置期限</option>
                <option value="overdue">已逾期</option>
                <option value="soon">7 天内到期</option>
            </select>
        </div>

        <div class="ebom-table-wrap">
            <table class="ebom-table">
                <thead>
                <tr><th>工程</th><th>类型</th><th>变更内容</th><th>状态</th><th>生效方式</th><th>处置截止</th><th>影响版本</th><th>时间</th><th class="ebom-col-actions">操作</th></tr>
                </thead>
                <tbody>
                @php($statusTone = ['draft' => '', 'pending' => 'warn', 'approved' => 'info', 'rejected' => 'danger', 'effective' => 'ok'])
                @forelse ($ecns as $ecn)
                    <tr>
                        <td>
                            <a href="{{ route('ebom.projects.edit', ['project' => $ecn->project_id]) }}">{{ $ecn->project?->name ?? '工程 #'.$ecn->project_id }}</a>
                            <div class="ebom-muted ebom-small">{{ $ecn->project?->version }}</div>
                        </td>
                        <td>{{ $types[$ecn->change_type] ?? $ecn->change_type }}</td>
                        <td>
                            <a href="{{ route('ebom.ecn.show', ['ecn' => $ecn->id]) }}">{{ \Illuminate\Support\Str::limit((string) $ecn->content, 42) }}</a>
                            @if ($ecn->reason)<div class="ebom-muted ebom-small">原因：{{ \Illuminate\Support\Str::limit((string) $ecn->reason, 40) }}</div>@endif
                        </td>
                        <td><span class="ebom-tag ebom-tag-{{ $statusTone[$ecn->status] ?? '' }}">{{ $statuses[$ecn->status] ?? $ecn->status }}</span></td>
                        <td class="ebom-small">
                            {{ ['immediate' => '立即', 'date' => '指定日期', 'batch' => '批次'][$ecn->effective_mode] ?? $ecn->effective_mode }}
                            @if ($ecn->effective_date)<div class="ebom-muted">{{ $ecn->effective_date->toDateString() }}</div>@endif
                            @if ($ecn->effective_batch)<div class="ebom-muted">{{ $ecn->effective_batch }}</div>@endif
                        </td>
                        <td class="ebom-small {{ $ecn->disposal_due_date && $ecn->disposal_due_date->isPast() && ! in_array($ecn->status, ['effective', 'rejected']) ? 'ebom-error' : '' }}">
                            {{ $ecn->disposal_due_date?->toDateString() ?? '—' }}
                        </td>
                        <td class="ebom-mono">{{ $ecn->affected_version ?: '—' }}</td>
                        <td class="ebom-muted ebom-small">{{ $ecn->created_at?->format('Y-m-d H:i') }}</td>
                        <td class="ebom-actions-cell">
                            @if ($ecn->status === 'pending')
                                <button type="button" class="ebom-link" wire:click="approve({{ $ecn->id }})">批准</button>
                                <button type="button" class="ebom-link ebom-link-danger" wire:click="reject({{ $ecn->id }})" wire:confirm="驳回该变更单？">驳回</button>
                            @elseif ($ecn->status === 'approved')
                                <button type="button" class="ebom-link" wire:click="effect({{ $ecn->id }})" wire:confirm="立即生效？工程版本会升版并生成只读快照。">生效</button>
                            @endif
                            <a class="ebom-link" href="{{ route('ebom.ecn.show', ['ecn' => $ecn->id]) }}">详情</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9">
                            <div class="ebom-empty">
                                <div class="ebom-empty-icon">⇄</div>
                                <p>没有变更单</p>
                                <p class="ebom-muted">在 BOM 编辑器里改料会自动记录；也可以在工程页「变更」页签手工发起</p>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="ebom-pagination">{{ $ecns->links() }}</div>
    </section>
</div>