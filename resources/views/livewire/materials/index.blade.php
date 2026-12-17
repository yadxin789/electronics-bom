<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>物料</h1>
            <p class="ebom-muted">
                共 <strong>{{ number_format($total) }}</strong> 个物料
                · 量产 {{ number_format($productionCount) }}
                · 停用/淘汰 {{ number_format($obsoleteCount) }}
            </p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn ebom-btn-primary" href="{{ route('ebom.materials.create') }}">＋ 新建物料</a>
        </div>
    </div>

    <div class="ebom-split">
        <aside class="ebom-card ebom-tree-panel">
            <button type="button" class="ebom-tree-item {{ $categoryId === null ? 'is-active' : '' }}" wire:click="selectCategory(null)">
                全部物料 <span class="ebom-count">{{ number_format($total) }}</span>
            </button>

            @foreach ($categories as $major)
                <div class="ebom-tree-group">
                    <button type="button" class="ebom-tree-item {{ $categoryId === $major->id ? 'is-active' : '' }}" wire:click="selectCategory({{ $major->id }})">
                        <span class="ebom-cat-code">{{ $major->code }}</span> {{ $major->name }}
                    </button>

                    @foreach ($major->children as $middle)
                        <button type="button" class="ebom-tree-item ebom-tree-level-2 {{ $categoryId === $middle->id ? 'is-active' : '' }}" wire:click="selectCategory({{ $middle->id }})">
                            {{ $middle->code }} {{ $middle->name }}
                        </button>

                        @foreach ($middle->children as $minor)
                            <button type="button" class="ebom-tree-item ebom-tree-level-3 {{ $categoryId === $minor->id ? 'is-active' : '' }}" wire:click="selectCategory({{ $minor->id }})">
                                {{ $minor->name }}
                            </button>
                        @endforeach
                    @endforeach
                </div>
            @endforeach
        </aside>

        <section class="ebom-card ebom-table-card">
            <div class="ebom-toolbar">
                <input type="search" class="ebom-input ebom-input-search" placeholder="料号 / 名称 / 规格 / 品牌 / 条码" wire:model.live.debounce.300ms="keyword">
                <select class="ebom-select" wire:model.live="lifecycle">
                    <option value="">全部生命周期</option>
                    <option value="sample">试样</option>
                    <option value="production">量产</option>
                    <option value="obsolete">停用</option>
                    <option value="discontinued">淘汰</option>
                </select>
                <select class="ebom-select" wire:model.live="brandId">
                    <option value="">全部品牌</option>
                    @foreach ($brands as $brand)
                        <option value="{{ $brand->id }}">{{ $brand->name }}</option>
                    @endforeach
                </select>
                <button type="button" class="ebom-btn" wire:click="clearFilters">清空筛选</button>
                <span class="ebom-toolbar-spacer"></span>
                <span class="ebom-muted">当前结果 {{ number_format($materials->total()) }} 条</span>
            </div>

            <div class="ebom-table-wrap">
                <table class="ebom-table">
                    <thead>
                    <tr>
                        <th>料号</th>
                        <th>名称</th>
                        <th>规格</th>
                        <th>分类</th>
                        <th>品牌</th>
                        <th>封装/尺寸</th>
                        <th>单位</th>
                        <th>生命周期</th>
                        <th>条码</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    @forelse ($materials as $material)
                        <tr>
                            <td><a class="ebom-mono" href="{{ route('ebom.materials.show', ['material' => $material->id]) }}">{{ $material->display_part_number }}</a></td>
                            <td>{{ $material->name }}</td>
                            <td class="ebom-muted">{{ $material->spec_text }}</td>
                            <td>{{ $material->category?->name }}</td>
                            <td>{{ $material->brand?->name ?? '—' }}</td>
                            <td>{{ $material->package ?: '—' }}</td>
                            <td>{{ $material->unit }}</td>
                            <td>
                                @php($badge = ['sample' => 'info', 'production' => 'ok', 'obsolete' => 'warn', 'discontinued' => 'danger'][$material->lifecycle] ?? '')
                                <span class="ebom-tag ebom-tag-{{ $badge }}">{{ ['sample' => '试样', 'production' => '量产', 'obsolete' => '停用', 'discontinued' => '淘汰'][$material->lifecycle] ?? $material->lifecycle }}</span>
                            </td>
                            <td class="ebom-mono">{{ $material->primaryBarcode?->value ?? '—' }}</td>
                            <td class="ebom-actions-cell">
                                <a href="{{ route('ebom.materials.show', ['material' => $material->id]) }}">详情</a>
                                <a href="{{ route('ebom.materials.edit', ['material' => $material->id]) }}">编辑</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10">
                                <div class="ebom-empty">
                                    <div class="ebom-empty-icon">◫</div>
                                    <p>还没有符合条件的物料</p>
                                    <p class="ebom-muted">先建一个物料，或清空筛选条件看看全部数据</p>
                                    <a class="ebom-btn ebom-btn-primary" href="{{ route('ebom.materials.create') }}">新建物料</a>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                    </tbody>
                </table>
            </div>

            {{ $materials->onEachSide(1)->links('electronics-bom::pagination') }}
        </section>
    </div>
</div>