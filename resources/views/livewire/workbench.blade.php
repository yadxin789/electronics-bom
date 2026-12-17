<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>工作台</h1>
            <p class="ebom-muted">今天要处理的都在这里：物料缺口、BOM 状态、最近改动。按 <kbd>Ctrl</kbd> + <kbd>K</kbd> 随时搜料号。</p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn" href="{{ route('ebom.materials.create') }}">＋ 新建物料</a>
            <a class="ebom-btn ebom-btn-primary" href="{{ route('ebom.projects.index') }}">BOM 工程</a>
        </div>
    </div>

    <div class="ebom-kpi-grid">
        <a class="ebom-kpi" href="{{ route('ebom.materials.index') }}">
            <span class="ebom-kpi-label">物料总数</span>
            <strong>{{ number_format($materialCount) }}</strong>
            <span class="ebom-kpi-sub">本月新增 {{ $newMaterials }}</span>
        </a>
        <a class="ebom-kpi" href="{{ route('ebom.projects.index') }}">
            <span class="ebom-kpi-label">BOM 工程</span>
            <strong>{{ $draft + $review + $released }}</strong>
            <span class="ebom-kpi-sub">草稿 {{ $draft }} · 评审 {{ $review }} · 发布 {{ $released }}</span>
        </a>
        <a class="ebom-kpi" href="{{ route('ebom.documents.index') }}">
            <span class="ebom-kpi-label">文档</span>
            <strong>{{ number_format($documentCount) }}</strong>
            <span class="ebom-kpi-sub">回收站 {{ $trashCount }}</span>
        </a>
        <a class="ebom-kpi {{ $missingPrice > 0 ? 'is-warn' : '' }}" href="{{ route('ebom.projects.index') }}">
            <span class="ebom-kpi-label">缺价行</span>
            <strong>{{ number_format($missingPrice) }}</strong>
            <span class="ebom-kpi-sub">没填单价的 BOM 行，成本会算不全</span>
        </a>
        <a class="ebom-kpi {{ $noSupplier > 0 ? 'is-warn' : '' }}" href="{{ route('ebom.projects.index') }}">
            <span class="ebom-kpi-label">未指定供应商</span>
            <strong>{{ number_format($noSupplier) }}</strong>
            <span class="ebom-kpi-sub">采购前需要补齐</span>
        </a>
    </div>

    <div class="ebom-grid-2">
        <section class="ebom-card">
            <div class="ebom-card-head">
                <h2 class="ebom-card-title">物料结构（6 大类）</h2>
                <a class="ebom-link" href="{{ route('ebom.categories.index') }}">管理分类</a>
            </div>
            <div class="ebom-dist">
                @php($max = max(1, collect($distribution)->max('count') ?? 1))
                @foreach ($distribution as $item)
                    <div class="ebom-dist-row">
                        <span class="ebom-dist-name"><span class="ebom-cat ebom-cat-{{ strtolower($item['code']) }}">{{ $item['code'] }}</span> {{ $item['name'] }}</span>
                        <span class="ebom-dist-bar"><span style="width: {{ round($item['count'] / $max * 100) }}%"></span></span>
                        <span class="ebom-dist-value">{{ $item['count'] }}</span>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="ebom-card">
            <div class="ebom-card-head">
                <h2 class="ebom-card-title">最近搜索 / 最近查看</h2>
                <a class="ebom-link" href="{{ route('ebom.search') }}">全局搜索</a>
            </div>
            @if ($recentSearches === [])
                <p class="ebom-muted">还没有搜索记录。搜一次料号，这里会出现关键词，方便重复查。</p>
            @else
                <div class="ebom-recent">
                    @foreach ($recentSearches as $word)
                        <a class="ebom-chip" href="{{ route('ebom.search', ['q' => $word]) }}">{{ $word }}</a>
                    @endforeach
                </div>
            @endif

            <h3 class="ebom-subtitle">快捷入口</h3>
            <div class="ebom-quick">
                <a class="ebom-quick-item" href="{{ route('ebom.materials.index', ['lifecycle' => 'obsolete']) }}">停用物料</a>
                <a class="ebom-quick-item" href="{{ route('ebom.documents.index') }}">文件中心</a>
                <a class="ebom-quick-item" href="{{ route('ebom.where-used') }}">反查用量</a>
                <a class="ebom-quick-item" href="{{ route('ebom.compare') }}">版本对比</a>
            </div>
        </section>
    </div>

    <section class="ebom-card ebom-table-card">
        <div class="ebom-card-head">
            <h2 class="ebom-card-title">最近编辑的 BOM 工程</h2>
            <a class="ebom-link" href="{{ route('ebom.projects.index') }}">全部工程</a>
        </div>
        <table class="ebom-table">
            <thead><tr><th>工程</th><th>版本</th><th>状态</th><th>行数</th><th>缺价</th><th>单台成本</th><th>更新</th></tr></thead>
            <tbody>
            @forelse ($projects as $project)
                <tr>
                    <td><a href="{{ route('ebom.projects.edit', ['project' => $project['id']]) }}">{{ $project['name'] }}</a></td>
                    <td class="ebom-mono">{{ $project['version'] }}</td>
                    <td><span class="ebom-tag {{ $project['status'] === 'released' ? 'ebom-tag-ok' : ($project['status'] === 'review' ? 'ebom-tag-warn' : '') }}">{{ ['draft' => '草稿', 'review' => '评审中', 'released' => '已发布', 'archived' => '归档'][$project['status']] ?? $project['status'] }}</span></td>
                    <td>{{ $project['items'] }}</td>
                    <td class="{{ $project['missing_price'] > 0 ? 'ebom-error' : '' }}">{{ $project['missing_price'] }}</td>
                    <td class="ebom-mono">{{ number_format($project['cost'], 2) }}</td>
                    <td class="ebom-muted ebom-small">{{ $project['updated_at'] }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="ebom-muted">还没有 BOM 工程，去「BOM 工程」新建一个。</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>

    <section class="ebom-card ebom-table-card">
        <div class="ebom-card-head">
            <h2 class="ebom-card-title">最近文档</h2>
            <a class="ebom-link" href="{{ route('ebom.documents.index') }}">文件中心</a>
        </div>
        <table class="ebom-table">
            <thead><tr><th>编号</th><th>标题</th><th>类型</th><th>版本</th><th>密级</th><th>更新</th></tr></thead>
            <tbody>
            @forelse ($documents as $document)
                <tr>
                    <td class="ebom-mono">{{ $document->code }}</td>
                    <td><a href="{{ route('ebom.documents.index') }}">{{ $document->title }}</a></td>
                    <td>{{ $document->typeLabel() }}</td>
                    <td class="ebom-mono">v{{ $document->versionLabel() }}</td>
                    <td><span class="ebom-tag ebom-tag-{{ $document->levelTone() }}">{{ $document->levelLabel() }}</span></td>
                    <td class="ebom-muted ebom-small">{{ $document->updated_at?->diffForHumans() }}</td>
                </tr>
            @empty
                <tr><td colspan="6" class="ebom-muted">还没有文档。</td></tr>
            @endforelse
            </tbody>
        </table>
    </section>
</div>