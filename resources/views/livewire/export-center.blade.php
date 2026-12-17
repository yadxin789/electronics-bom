<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <p class="ebom-breadcrumb"><a href="{{ route('ebom.workbench') }}">工作台</a> / 导出中心</p>
            <h1>导出中心</h1>
            <p class="ebom-muted">{{ count($templates) }} 种模板 · 可选列 · 工程范围 · xlsx / csv，导的是当前数据，不是缓存。</p>
        </div>
        <div class="ebom-page-actions">
            <button type="button" class="ebom-btn ebom-btn-primary" wire:click="export">导出</button>
        </div>
    </div>

    @if ($flash)
        <div class="ebom-alert ebom-alert-warn">{{ $flash }}</div>
    @endif

    <section class="ebom-card">
        <div class="ebom-toolbar ebom-export-toolbar">
            <label class="ebom-field">
                <span>模板</span>
                <select wire:model.live="template">
                    @foreach ($templates as $key => $item)
                        <option value="{{ $key }}">{{ $item['label'] }}</option>
                    @endforeach
                </select>
            </label>

            @if ($definition['scope'] === 'project')
                <label class="ebom-field">
                    <span>工程</span>
                    <select wire:model.live="projectId">
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}">{{ $project->name }} {{ $project->version }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="ebom-field">
                    <span>目标数量</span>
                    <input type="number" min="1" step="1" wire:model.live.debounce.500ms="targetQty">
                </label>
            @endif

            <label class="ebom-field">
                <span>格式</span>
                <select wire:model="format">
                    <option value="xlsx">Excel (.xlsx)</option>
                    <option value="csv">CSV (.csv)</option>
                </select>
            </label>
        </div>

        <div class="ebom-export-columns">
            <div class="ebom-export-columns-head">
                <strong>导出列</strong>
                <button type="button" class="ebom-link" wire:click="selectAllColumns">全选</button>
            </div>
            <div class="ebom-chips">
                @foreach ($availableColumns as $key => $label)
                    <label class="ebom-chip ebom-chip-toggle {{ in_array($key, $columns, true) ? 'is-on' : '' }}">
                        <input type="checkbox" value="{{ $key }}" wire:model.live="columns">
                        {{ $label }}
                    </label>
                @endforeach
            </div>
        </div>
    </section>

    <section class="ebom-card ebom-table-card">
        <div class="ebom-card-head">
            <h2 class="ebom-card-title">预览</h2>
            <span class="ebom-muted ebom-small">前 {{ count($preview) }} 行（导出为全量，单模板上限 2 万行）</span>
        </div>

        @if (empty($preview))
            <div class="ebom-empty">
                <div class="ebom-empty-icon">⤓</div>
                <p>当前条件没有数据</p>
                <p class="ebom-muted">换模板、换工程，或先在 BOM 编辑器里补数据</p>
            </div>
        @else
            <div class="ebom-table-wrap">
                <table class="ebom-table ebom-table-compact">
                    <thead>
                    <tr>
                        @foreach ($previewHeaders as $heading)
                            <th>{{ $heading }}</th>
                        @endforeach
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($preview as $row)
                        <tr>
                            @foreach ($row as $cell)
                                <td>{{ is_scalar($cell) ? $cell : json_encode($cell, JSON_UNESCAPED_UNICODE) }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>