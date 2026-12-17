<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>全局搜索</h1>
            <p class="ebom-muted">支持料号、旧料号、名称、规格、品牌、MPN、条码；扫描枪直接扫入即可命中。</p>
        </div>
    </div>

    <section class="ebom-card ebom-search-hero">
        <form wire:submit="search" class="ebom-inline ebom-search-form">
            <input type="search" class="ebom-input" placeholder="输入料号 / 名称 / 品牌 / MPN / 条码后回车" wire:model.live.debounce.300ms="q" autofocus>
            <button type="submit" class="ebom-btn ebom-btn-primary">搜索</button>
        </form>

        @if ($recent)
            <div class="ebom-recent">
                <span class="ebom-muted">最近搜索：</span>
                @foreach ($recent as $word)
                    <button type="button" class="ebom-chip" wire:click="$set('q', @js($word))">{{ $word }}</button>
                @endforeach
            </div>
        @endif
    </section>

    @if (trim($q) === '')
        <div class="ebom-empty ebom-card">
            <div class="ebom-empty-icon">⌕</div>
            <p>输入关键词开始搜索</p>
            <p class="ebom-muted">常用场景：扫条码收货、按旧料号反查、按品牌 + 参数找替代料</p>
        </div>
    @else
        <section class="ebom-card">
            <div class="ebom-toolbar">
                <strong>“{{ $q }}” 命中 {{ number_format($results['total'] ?? 0) }} 个物料</strong>
                <span class="ebom-toolbar-spacer"></span>
                <span class="ebom-muted">耗时 {{ $results['took_ms'] ?? 0 }} ms</span>
            </div>

            <table class="ebom-table">
                <thead><tr><th>料号</th><th>名称</th><th>规格</th><th>分类</th><th>品牌</th><th>MPN</th><th>生命周期</th></tr></thead>
                <tbody>
                @forelse ($results['materials'] ?? [] as $row)
                    <tr>
                        <td><a class="ebom-mono" href="{{ route('ebom.materials.show', ['material' => $row['id']]) }}">{{ $row['display_part_number'] }}</a></td>
                        <td>{{ $row['name'] }}</td>
                        <td class="ebom-muted">{{ $row['spec_text'] }}</td>
                        <td>{{ $row['category'] }}</td>
                        <td>{{ $row['brand'] ?? '—' }}</td>
                        <td class="ebom-mono">{{ $row['mpn'] ?? '—' }}</td>
                        <td>{{ ['sample' => '试样', 'production' => '量产', 'obsolete' => '停用', 'discontinued' => '淘汰'][$row['lifecycle']] ?? $row['lifecycle'] }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="ebom-muted">没有匹配的物料，试试更短的关键词或旧料号。</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>

        @if (! empty($results['projects']))
            <section class="ebom-card">
                <h2 class="ebom-card-title">相关 BOM 工程</h2>
                <table class="ebom-table">
                    <thead><tr><th>工程</th><th>版本</th><th>状态</th></tr></thead>
                    <tbody>
                    @foreach ($results['projects'] as $project)
                        <tr>
                            <td><a href="{{ route('ebom.projects.edit', ['project' => $project['id']]) }}">{{ $project['name'] }}</a></td>
                            <td class="ebom-mono">{{ $project['version'] }}</td>
                            <td>{{ $project['status'] }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    @endif
</div>