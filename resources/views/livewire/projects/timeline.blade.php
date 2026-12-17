<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <p class="ebom-breadcrumb">
                <a href="{{ route('ebom.projects.index') }}">BOM 工程</a> /
                <a href="{{ route('ebom.projects.edit', ['project' => $project->id]) }}">{{ $project->name }}</a>
            </p>
            <h1>版本时间轴 <span class="ebom-mono ebom-muted">{{ $project->version }}</span></h1>
            <p class="ebom-muted">当前状态：{{ ['draft' => '草稿', 'review' => '评审中', 'released' => '已发布', 'archived' => '归档'][$project->status] ?? $project->status }}；快照只读，ECN 生效自动升版并留档</p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn" href="{{ route('ebom.projects.edit', ['project' => $project->id]) }}">返回编辑器</a>
            <a class="ebom-btn" href="{{ route('ebom.compare') }}">版本对比</a>
        </div>
    </div>

    @if ($entries === [])
        <div class="ebom-empty ebom-card">
            <div class="ebom-empty-icon">◷</div>
            <p>还没有版本历史</p>
            <p class="ebom-muted">BOM 发布或变更单生效后，这里会出现只读快照与对应的 ECN</p>
        </div>
    @else
        <section class="ebom-card">
            <ol class="ebom-timeline">
                @foreach ($entries as $entry)
                    <li class="ebom-timeline-item is-{{ $entry['kind'] }} {{ $entry['state'] === 'tampered' ? 'is-tampered' : '' }}">
                        <div class="ebom-timeline-dot"></div>
                        <div class="ebom-timeline-body">
                            <div class="ebom-timeline-head">
                                <strong>{{ $entry['title'] }}</strong>
                                <span class="ebom-tag {{ $entry['kind'] === 'snapshot' ? 'ebom-tag-ok' : 'ebom-tag-info' }}">{{ $entry['kind'] === 'snapshot' ? '快照' : '变更' }}</span>
                                <span class="ebom-muted ebom-small">{{ $entry['at']?->format('Y-m-d H:i') }}</span>
                            </div>
                            <div class="ebom-muted ebom-small">{{ $entry['subtitle'] }}</div>
                            <div class="ebom-timeline-meta">
                                <span class="ebom-tag {{ $entry['state'] === 'tampered' ? 'ebom-tag-danger' : 'ebom-tag' }}">{{ $entry['badge'] }}</span>
                                @if ($entry['ecn_id'])
                                    <a class="ebom-link" href="{{ route('ebom.ecn.show', ['ecn' => $entry['ecn_id']]) }}">查看 ECN</a>
                                @endif
                                @if ($entry['snapshot_id'])
                                    <a class="ebom-link" href="{{ route('ebom.compare', ['from' => $entry['snapshot_id']]) }}">参与对比</a>
                                @endif
                            </div>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endif
</div>