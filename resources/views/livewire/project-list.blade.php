<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>BOM 工程</h1>
            <p class="ebom-muted">
                共 {{ $projects->count() }} 个工程 · 草稿 {{ $draftCount }} · 评审中 {{ $reviewCount }} · 已发布 {{ $releasedCount }}
            </p>
        </div>
        <div class="ebom-page-actions">
            <button type="button" class="ebom-btn ebom-btn-primary" wire:click="toggleCreate">{{ $showCreate ? '收起' : '＋ 新建工程' }}</button>
        </div>
    </div>

    @if ($showCreate)
        <section class="ebom-card">
            <h2 class="ebom-card-title">新建工程</h2>
            <form wire:submit="create" class="ebom-form-grid">
                <label class="ebom-field">
                    <span>工程名称 <em>*</em></span>
                    <input type="text" wire:model="name" placeholder="如 DL-120W 电源板">
                    @error('name') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
                <label class="ebom-field">
                    <span>版本号 <em>*</em></span>
                    <input type="text" wire:model="version" placeholder="A0">
                    @error('version') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
                <div class="ebom-field">
                    <span>&nbsp;</span>
                    <button type="submit" class="ebom-btn ebom-btn-primary">新建并进入编辑</button>
                </div>
            </form>
        </section>
    @endif

    <section class="ebom-card ebom-table-card">
        <div class="ebom-toolbar">
            <input type="search" class="ebom-input ebom-input-search" placeholder="按工程名称搜索" wire:model.live.debounce.300ms="keyword">
            <select class="ebom-select" wire:model.live="status">
                <option value="">全部状态</option>
                <option value="draft">草稿</option>
                <option value="review">评审中</option>
                <option value="released">已发布</option>
                <option value="archived">归档</option>
            </select>
        </div>

        <div class="ebom-table-wrap">
            <table class="ebom-table">
                <thead>
                <tr><th>工程</th><th>版本</th><th>状态</th><th>行数</th><th>物料种数</th><th>缺价行</th><th>单台成本</th><th>验证</th><th>更新时间</th><th></th></tr>
                </thead>
                <tbody>
                @forelse ($projects as $project)
                    @php($cost = $costs[$project->id] ?? null)
                    @php($statusMap = ['draft' => ['草稿', 'info'], 'review' => ['评审中', 'warn'], 'released' => ['已发布', 'ok'], 'archived' => ['归档', '']])
                    <tr>
                        <td><a href="{{ route('ebom.projects.edit', ['project' => $project->id]) }}">{{ $project->name }}</a></td>
                        <td class="ebom-mono">{{ $project->version }}</td>
                        <td><span class="ebom-tag ebom-tag-{{ $statusMap[$project->status][1] ?? '' }}">{{ $statusMap[$project->status][0] ?? $project->status }}</span></td>
                        <td>{{ $project->items_count }}</td>
                        <td>{{ $cost['materials'] ?? 0 }}</td>
                        <td class="{{ ($cost['missing_price'] ?? 0) > 0 ? 'ebom-error' : '' }}">{{ $cost['missing_price'] ?? 0 }}</td>
                        <td class="ebom-mono">{{ number_format($cost['total_cost'] ?? 0, 2) }}</td>
                        <td>{{ $project->validated ? '已验证' : '未验证' }}</td>
                        <td class="ebom-muted">{{ $project->updated_at?->format('Y-m-d H:i') }}</td>
                        <td class="ebom-actions-cell">
                            <a href="{{ route('ebom.projects.edit', ['project' => $project->id]) }}">打开</a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">
                            <div class="ebom-empty">
                                <div class="ebom-empty-icon">▤</div>
                                <p>还没有 BOM 工程</p>
                                <p class="ebom-muted">一个工程 = 一个整机型号的一套 BOM</p>
                                <button type="button" class="ebom-btn ebom-btn-primary" wire:click="toggleCreate">新建工程</button>
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>