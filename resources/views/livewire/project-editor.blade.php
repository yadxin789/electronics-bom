<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <p class="ebom-breadcrumb">
                <a href="{{ route('ebom.projects.index') }}">BOM 工程</a> /
                {{ $project->name }}
            </p>
            <h1>
                {{ $project->name }}
                <span class="ebom-tag">{{ $project->version }}</span>
                @php($statusMap = ['draft' => ['草稿', 'info'], 'review' => ['评审中', 'warn'], 'released' => ['已发布', 'ok'], 'archived' => ['归档', '']])
                <span class="ebom-tag ebom-tag-{{ $statusMap[$project->status][1] ?? '' }}">{{ $statusMap[$project->status][0] ?? $project->status }}</span>
                @if ($project->isReadOnly())<span class="ebom-tag ebom-tag-warn">只读</span>@endif
            </h1>
            <p class="ebom-muted">
                {{ $summary['rows'] }} 行 · {{ $summary['materials'] }} 种物料 ·
                阻断 {{ $blockingCount }} / 警告 {{ $warningCount }} ·
                {{ $project->validated ? '已验证' : '未验证' }}
                @if ($project->effective_from) · 生效自 {{ $project->effective_from }}@endif
            </p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn" href="{{ route('ebom.projects.index') }}">返回列表</a>
            <a class="ebom-btn" href="{{ route('ebom.projects.timeline', ['project' => $project->id]) }}">版本时间轴</a>
            <button type="button" class="ebom-btn" wire:click="verify">验证 BOM</button>
            @if ($project->status === \ElectronicsBom\Models\BomProject::DRAFT)
                <button type="button" class="ebom-btn ebom-btn-primary" wire:click="submitReview">提交评审</button>
            @endif
            @if ($project->status === \ElectronicsBom\Models\BomProject::REVIEW)
                <button type="button" class="ebom-btn" wire:click="rejectReview">驳回</button>
                <button type="button" class="ebom-btn ebom-btn-primary" wire:click="publish" @if ($blockingCount > 0) disabled title="有阻断项未通过" @endif>评审通过并发布</button>
            @endif
            <button type="button" class="ebom-btn" wire:click="snapshot">生成快照</button>
            <button type="button" class="ebom-btn" wire:click="exportCsv">导出 CSV</button>
        </div>
    </div>

    @if ($message)<div class="ebom-alert ebom-alert-ok">{{ $message }}</div>@endif
    @if ($errorMessage)<div class="ebom-alert ebom-alert-danger">{{ $errorMessage }}</div>@endif
    @if (session('ebom.error'))<div class="ebom-alert ebom-alert-danger">{{ session('ebom.error') }}</div>@endif
    @if (session('ebom.message'))<div class="ebom-alert ebom-alert-ok">{{ session('ebom.message') }}</div>@endif

    <div class="ebom-editor">
        {{-- 左：结构树 --}}
        <aside class="ebom-editor-tree">
            <div class="ebom-editor-tree-head">
                <strong>结构</strong>
                <span class="ebom-muted">{{ $summary['rows'] }} 行</span>
            </div>
            @forelse ($rows as $row)
                <div class="ebom-tree-row {{ $selectedRowId === $row->id ? 'is-active' : '' }}" style="padding-left: {{ 8 + ($row->level - 1) * 14 }}px" wire:key="tree-{{ $row->id }}">
                    <button type="button" class="ebom-tree-row-btn" wire:click="selectRow({{ $row->id }})">
                        <span class="ebom-mono">{{ $row->line_no }}</span>
                        <span class="ebom-tree-row-name">{{ $row->material?->name ?? '（物料已删）' }}</span>
                        <span class="ebom-muted ebom-mono">{{ $row->quantity }}</span>
                    </button>
                </div>
            @empty
                <p class="ebom-muted ebom-editor-tree-empty">还没有行，点「添加物料」开始</p>
            @endforelse
        </aside>

        {{-- 中：表格 --}}
        <section class="ebom-editor-main">
            <div class="ebom-editor-tabs">
                @foreach (['table' => '表格', 'cost' => '成本', 'issues' => '校验（'.$blockingCount.'/'.$warningCount.'）'] as $key => $label)
                    <button type="button" class="ebom-tab {{ $tab === $key ? 'is-active' : '' }}" wire:click="$set('tab', '{{ $key }}')">{{ $label }}</button>
                @endforeach
            </div>

            @if ($tab === 'table')
                <div class="ebom-editor-toolbar">
                    <button type="button" class="ebom-btn ebom-btn-primary" wire:click="openAddPanel">＋ 添加物料</button>
                    <button type="button" class="ebom-btn" wire:click="selectAll">{{ count($selected) ? '取消全选' : '全选' }}</button>

                    @if (count($selected))
                        <span class="ebom-batch">
                            已选 {{ count($selected) }} 行
                            <input type="number" step="0.5" min="0" class="ebom-input-inline" placeholder="损耗%" onkeydown="if(event.key==='Enter'){ $wire.batchAttrition(this.value) }">
                            <select class="ebom-select ebom-select-inline" onchange="$wire.batchAssembly(this.value)">
                                <option value="">批量装配方式…</option>
                                @foreach (\ElectronicsBom\Models\BomItem::ASSEMBLY_METHODS as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="ebom-link ebom-link-danger" wire:click="batchDelete" wire:confirm="删除选中的 {{ count($selected) }} 行及其子行？">批量删除</button>
                        </span>
                    @endif

                    <span class="ebom-toolbar-spacer"></span>

                    <label class="ebom-inline ebom-muted">
                        目标数量
                        <input type="number" min="1" step="1" class="ebom-input-inline" value="{{ $targetQuantity }}" wire:change="setTargetQuantity($event.target.value)">
                    </label>

                    <details class="ebom-columns">
                        <summary class="ebom-btn">列设置</summary>
                        <div class="ebom-columns-panel">
                            @foreach ($columns as $key => [$label, $default])
                                <label class="ebom-columns-item">
                                    <input type="checkbox" @checked(in_array($key, $visible, true)) wire:click="toggleColumn('{{ $key }}')">
                                    {{ $label }}
                                </label>
                            @endforeach
                        </div>
                    </details>
                </div>

                <div class="ebom-bom-wrap">
                    <table class="ebom-table ebom-bom-table">
                        <thead>
                        <tr>
                            <th class="ebom-bom-check"><input type="checkbox" @checked(count($selected) > 0 && count($selected) === $rows->count()) wire:click="selectAll"></th>
                            @if (in_array('line_no', $visible, true))<th>行号</th>@endif
                            @if (in_array('level', $visible, true))<th>层级</th>@endif
                            @if (in_array('designators', $visible, true))<th>位号</th>@endif
                            @if (in_array('part_number', $visible, true))<th>内部料号</th>@endif
                            @if (in_array('name', $visible, true))<th>物料名称</th>@endif
                            @if (in_array('spec_text', $visible, true))<th>规格描述</th>@endif
                            @if (in_array('category', $visible, true))<th>材料大类</th>@endif
                            @if (in_array('brand', $visible, true))<th>品牌</th>@endif
                            @if (in_array('mpn', $visible, true))<th>制造商 / MPN</th>@endif
                            @if (in_array('supplier', $visible, true))<th>供应商</th>@endif
                            @if (in_array('supplier_code', $visible, true))<th>供应商编码</th>@endif
                            @if (in_array('barcode', $visible, true))<th>厂商条码</th>@endif
                            @if (in_array('package', $visible, true))<th>封装/尺寸</th>@endif
                            @if (in_array('quantity', $visible, true))<th>用量</th>@endif
                            @if (in_array('unit', $visible, true))<th>单位</th>@endif
                            @if (in_array('attrition', $visible, true))<th>损耗率</th>@endif
                            @if (in_array('unit_price', $visible, true))<th>单价</th>@endif
                            @if (in_array('amount', $visible, true))<th>金额</th>@endif
                            @if (in_array('alternate', $visible, true))<th>替代组</th>@endif
                            @if (in_array('is_critical', $visible, true))<th>关键件</th>@endif
                            @if (in_array('assembly_method', $visible, true))<th>装配方式</th>@endif
                            @if (in_array('lifecycle', $visible, true))<th>生命周期</th>@endif
                            @if (in_array('attachments', $visible, true))<th>附件</th>@endif
                            @if (in_array('rounding_multiple', $visible, true))<th>取整倍数</th>@endif
                            @if (in_array('setup_quantity', $visible, true))<th>准备量</th>@endif
                            @if (in_array('notes', $visible, true))<th>备注</th>@endif
                        </tr>
                        </thead>
                        <tbody>
                        @forelse ($rows as $row)
                            @php($material = $row->material)
                            <tr class="{{ $selectedRowId === $row->id ? 'is-active' : '' }} {{ in_array($row->id, $selected, true) ? 'is-checked' : '' }}" wire:key="row-{{ $row->id }}">
                                <td class="ebom-bom-check"><input type="checkbox" @checked(in_array($row->id, $selected, true)) wire:click="toggleSelect({{ $row->id }})"></td>
                                @if (in_array('line_no', $visible, true))
                                    <td><button type="button" class="ebom-link ebom-mono" wire:click="selectRow({{ $row->id }})">{{ $row->line_no }}</button></td>
                                @endif
                                @if (in_array('level', $visible, true))
                                    <td>
                                        <span class="ebom-level" style="padding-left: {{ ($row->level - 1) * 10 }}px">{{ $row->levelLabel() }}</span>
                                    </td>
                                @endif
                                @if (in_array('designators', $visible, true))
                                    <td><input class="ebom-cell-input ebom-mono" value="{{ implode(',', $row->designators ?? []) }}" wire:change="updateCell({{ $row->id }}, 'designators', $event.target.value)" @disabled($project->isReadOnly())></td>
                                @endif
                                @if (in_array('part_number', $visible, true))
                                    <td>
                                        @if ($material)
                                            <a class="ebom-mono" href="{{ route('ebom.materials.show', ['material' => $material->id]) }}">{{ $material->display_part_number }}</a>
                                        @else
                                            <span class="ebom-tag ebom-tag-danger">物料已删</span>
                                        @endif
                                    </td>
                                @endif
                                @if (in_array('name', $visible, true))<td>{{ $material?->name }}</td>@endif
                                @if (in_array('spec_text', $visible, true))<td class="ebom-muted ebom-ellipsis" title="{{ $material?->spec_text }}">{{ $material?->spec_text }}</td>@endif
                                @if (in_array('category', $visible, true))
                                    <td>
                                        @if ($material?->category)
                                            <span class="ebom-cat ebom-cat-{{ strtolower($material->category->code) }}">{{ $material->category->name }}</span>
                                        @endif
                                    </td>
                                @endif
                                @if (in_array('brand', $visible, true))<td>{{ $material?->brand?->name }}</td>@endif
                                @if (in_array('mpn', $visible, true))
                                    <td class="ebom-mpn-cell">
                                        <span>{{ $material?->mpns->first()?->manufacturer?->name }}</span>
                                        <span class="ebom-mono">{{ $material?->mpns->first()?->mpn }}</span>
                                    </td>
                                @endif
                                @if (in_array('supplier', $visible, true))
                                    <td>
                                        <select class="ebom-cell-select" wire:change="updateCell({{ $row->id }}, 'supplier_id', $event.target.value)" @disabled($project->isReadOnly())>
                                            <option value="">（默认）</option>
                                            @foreach ($suppliers as $supplier)
                                                <option value="{{ $supplier->id }}" @selected((int) $row->effectiveSupplierId() === $supplier->id)>{{ $supplier->name }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endif
                                @if (in_array('supplier_code', $visible, true))
                                    <td class="ebom-mono">{{ $row->effectiveSupplierPart()?->spn ?? '—' }}</td>
                                @endif
                                @if (in_array('barcode', $visible, true))
                                    <td class="ebom-mono">{{ $material?->primaryBarcode?->value ?? '—' }}</td>
                                @endif
                                @if (in_array('package', $visible, true))<td>{{ $material?->package }}</td>@endif
                                @if (in_array('quantity', $visible, true))
                                    <td><input type="number" step="0.0001" min="0" class="ebom-cell-input" value="{{ $row->quantity }}" wire:change="updateCell({{ $row->id }}, 'quantity', $event.target.value)" @disabled($project->isReadOnly())></td>
                                @endif
                                @if (in_array('unit', $visible, true))<td>{{ $row->unit }}</td>@endif
                                @if (in_array('attrition', $visible, true))
                                    <td><input type="number" step="0.5" min="0" class="ebom-cell-input" value="{{ $row->attrition }}" wire:change="updateCell({{ $row->id }}, 'attrition', $event.target.value)" @disabled($project->isReadOnly())></td>
                                @endif
                                @if (in_array('unit_price', $visible, true))
                                    @php($price = $row->effectiveUnitPrice())
                                    <td>
                                        <input type="number" step="0.0001" min="0" class="ebom-cell-input" value="{{ $price }}" placeholder="缺价" wire:change="updateCell({{ $row->id }}, 'unit_price', $event.target.value)" @disabled($project->isReadOnly())>
                                    </td>
                                @endif
                                @if (in_array('amount', $visible, true))
                                    @php($amount = $row->amount($targetQuantity))
                                    <td class="ebom-mono">{{ $amount === null ? '缺价' : number_format($amount, 2) }}</td>
                                @endif
                                @if (in_array('alternate', $visible, true))<td class="ebom-muted">—</td>@endif
                                @if (in_array('is_critical', $visible, true))
                                    <td><input type="checkbox" @checked($row->is_critical) wire:change="updateCell({{ $row->id }}, 'is_critical', $event.target.checked)" @disabled($project->isReadOnly())></td>
                                @endif
                                @if (in_array('assembly_method', $visible, true))
                                    <td>
                                        <select class="ebom-cell-select" wire:change="updateCell({{ $row->id }}, 'assembly_method', $event.target.value)" @disabled($project->isReadOnly())>
                                            <option value="">—</option>
                                            @foreach (\ElectronicsBom\Models\BomItem::ASSEMBLY_METHODS as $value => $label)
                                                <option value="{{ $value }}" @selected($row->assembly_method === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                @endif
                                @if (in_array('lifecycle', $visible, true))
                                    <td>
                                        @php($life = $material?->lifecycle)
                                        <span class="ebom-tag {{ in_array($life, ['obsolete', 'discontinued'], true) ? 'ebom-tag-danger' : '' }}">
                                            {{ ['sample' => '试样', 'production' => '量产', 'obsolete' => '停用', 'discontinued' => '淘汰'][$life] ?? '—' }}
                                        </span>
                                    </td>
                                @endif
                                @if (in_array('attachments', $visible, true))<td class="ebom-muted">{{ $row->attachments()->count() ?: '—' }}</td>@endif
                                @if (in_array('rounding_multiple', $visible, true))
                                    <td><input type="number" step="1" min="1" class="ebom-cell-input" value="{{ $row->rounding_multiple }}" wire:change="updateCell({{ $row->id }}, 'rounding_multiple', $event.target.value)" @disabled($project->isReadOnly())></td>
                                @endif
                                @if (in_array('setup_quantity', $visible, true))
                                    <td><input type="number" step="0.0001" min="0" class="ebom-cell-input" value="{{ $row->setup_quantity }}" wire:change="updateCell({{ $row->id }}, 'setup_quantity', $event.target.value)" @disabled($project->isReadOnly())></td>
                                @endif
                                @if (in_array('notes', $visible, true))
                                    <td><input class="ebom-cell-input" value="{{ $row->notes }}" wire:change="updateCell({{ $row->id }}, 'notes', $event.target.value)" @disabled($project->isReadOnly())></td>
                                @endif
                            </tr>
                        @empty
                            <tr>
                                <td colspan="20">
                                    <div class="ebom-empty">
                                        <div class="ebom-empty-icon">▤</div>
                                        <p>BOM 还是空的</p>
                                        <p class="ebom-muted">从「添加物料」开始，或在 Excel 里整理好后走导入</p>
                                        <button type="button" class="ebom-btn ebom-btn-primary" wire:click="openAddPanel">＋ 添加物料</button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="ebom-summary">
                    <div class="ebom-summary-item"><span>行数</span><strong>{{ $summary['rows'] }}</strong></div>
                    <div class="ebom-summary-item"><span>物料种数</span><strong>{{ $summary['materials'] }}</strong></div>
                    <div class="ebom-summary-item ebom-summary-wide">
                        <span>分类分布</span>
                        <strong>
                            @foreach ($summary['by_category'] as $code => $count)
                                <span class="ebom-cat ebom-cat-{{ strtolower($code) }}">{{ $code }} {{ $count }}</span>
                            @endforeach
                        </strong>
                    </div>
                    <div class="ebom-summary-item {{ $summary['missing_price'] ? 'is-warn' : '' }}"><span>缺价行</span><strong>{{ $summary['missing_price'] }}</strong></div>
                    <div class="ebom-summary-item"><span>总成本（×{{ rtrim(rtrim(number_format($targetQuantity, 2, '.', ''), '0'), '.') }}）</span><strong>{{ number_format($summary['total_cost'], 2) }}</strong></div>
                </div>
            @endif

            @if ($tab === 'cost')
                <div class="ebom-editor-toolbar">
                    @foreach (['base' => '基础用量', 'with_attrition' => '含损耗', 'full' => '含损耗+准备量'] as $mode => $label)
                        <button type="button" class="ebom-btn {{ $costMode === $mode ? 'ebom-btn-primary' : '' }}" wire:click="setCostMode('{{ $mode }}')">{{ $label }}</button>
                    @endforeach
                    <span class="ebom-toolbar-spacer"></span>
                    <span class="ebom-muted">目标数量 ×{{ $targetQuantity }} · 缺价 {{ $cost['missing_price'] }} 行 · 合计 <strong>{{ number_format($cost['total'], 2) }}</strong></span>
                </div>

                <div class="ebom-bom-wrap">
                    <table class="ebom-table">
                        <thead><tr><th>行号</th><th>料号</th><th>名称</th><th>分类</th><th>供应商</th><th>需求量</th><th>单价</th><th>金额</th></tr></thead>
                        <tbody>
                        @foreach ($cost['lines'] as $line)
                            <tr>
                                <td>{{ $line['line_no'] }}</td>
                                <td class="ebom-mono">{{ $line['part_number'] }}</td>
                                <td style="padding-left: {{ 10 + ($line['level'] - 1) * 14 }}px">{{ $line['name'] }}</td>
                                <td>{{ $line['category'] }}</td>
                                <td>{{ $line['supplier'] ?? '—' }}</td>
                                <td>{{ $line['quantity'] }} {{ $line['unit'] }}</td>
                                <td>{{ $line['unit_price'] === null ? '缺价' : number_format($line['unit_price'], 4) }}</td>
                                <td class="ebom-mono">{{ $line['amount'] === null ? '—' : number_format($line['amount'], 2) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($tab === 'issues')
                <div class="ebom-issues">
                    @forelse ($issues as $issue)
                        <div class="ebom-issue {{ $issue['level'] === 'blocking' ? 'is-blocking' : 'is-warning' }}">
                            <span class="ebom-issue-level">{{ $issue['level'] === 'blocking' ? '阻断' : '警告' }}</span>
                            <span class="ebom-issue-text">{{ $issue['message'] }}</span>
                            @if ($issue['item_id'])
                                <button type="button" class="ebom-link" wire:click="selectRow({{ $issue['item_id'] }})">定位</button>
                            @endif
                        </div>
                    @empty
                        <div class="ebom-alert ebom-alert-ok">没有发现问题，可以提交评审</div>
                    @endforelse
                </div>
            @endif
        </section>

        {{-- 右：行详情 / 添加物料 --}}
        <aside class="ebom-editor-drawer">
            @if ($showAddPanel)
                <div class="ebom-drawer-head">
                    <strong>添加物料</strong>
                    <button type="button" class="ebom-link" wire:click="closeAddPanel">关闭</button>
                </div>
                <p class="ebom-muted">输入料号/名称/品牌/条码，回车搜索；扫码枪直接扫即可命中。</p>
                <form wire:submit="addByBarcode" class="ebom-inline">
                    <input type="text" class="ebom-input" placeholder="料号、名称、条码…" wire:model="materialKeyword" autofocus>
                    <button type="submit" class="ebom-btn ebom-btn-primary">搜索</button>
                </form>

                @if ($selectedRowId)
                    <p class="ebom-hint">将作为第 {{ $rows->firstWhere('id', $selectedRowId)?->line_no }} 行的子件加入</p>
                @endif

                <div class="ebom-add-results">
                    @forelse ($materialResults as $result)
                        <div class="ebom-add-item">
                            <div>
                                <div class="ebom-mono">{{ $result['display_part_number'] }}</div>
                                <div>{{ $result['name'] }}</div>
                                <div class="ebom-muted">{{ $result['brand'] }} {{ $result['package'] }}</div>
                            </div>
                            <button type="button" class="ebom-btn" wire:click="addMaterial({{ $result['id'] }})">加入</button>
                        </div>
                    @empty
                        <p class="ebom-muted">没有搜索结果</p>
                    @endforelse
                </div>
            @elseif ($selectedRow)
                @php($row = $selectedRow)
                <div class="ebom-drawer-head">
                    <strong>第 {{ $row->line_no }} 行 · {{ $row->levelLabel() }}</strong>
                    <button type="button" class="ebom-link" wire:click="selectRow({{ $row->id }})">关闭</button>
                </div>

                <h3 class="ebom-drawer-title">{{ $row->material?->name }}</h3>
                <p class="ebom-mono ebom-muted">{{ $row->material?->display_part_number }}</p>

                <div class="ebom-drawer-actions">
                    <button type="button" class="ebom-btn" wire:click="moveRow({{ $row->id }}, -1)">上移</button>
                    <button type="button" class="ebom-btn" wire:click="moveRow({{ $row->id }}, 1)">下移</button>
                    <button type="button" class="ebom-btn" wire:click="indentRow({{ $row->id }})">降级</button>
                    <button type="button" class="ebom-btn" wire:click="outdentRow({{ $row->id }})">升级</button>
                </div>

                <div class="ebom-form-stack">
                    <label class="ebom-field">
                        <span>位号</span>
                        <input type="text" value="{{ implode(',', $row->designators ?? []) }}" wire:change="updateCell({{ $row->id }}, 'designators', $event.target.value)" placeholder="R1,R2 或 R1-R10">
                    </label>
                    <label class="ebom-field">
                        <span>用量</span>
                        <input type="number" step="0.0001" value="{{ $row->quantity }}" wire:change="updateCell({{ $row->id }}, 'quantity', $event.target.value)">
                    </label>
                    <label class="ebom-field">
                        <span>损耗率 %</span>
                        <input type="number" step="0.5" value="{{ $row->attrition }}" wire:change="updateCell({{ $row->id }}, 'attrition', $event.target.value)">
                    </label>
                    <label class="ebom-field">
                        <span>装配方式</span>
                        <select wire:change="updateCell({{ $row->id }}, 'assembly_method', $event.target.value)">
                            <option value="">未指定</option>
                            @foreach (\ElectronicsBom\Models\BomItem::ASSEMBLY_METHODS as $value => $label)
                                <option value="{{ $value }}" @selected($row->assembly_method === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="ebom-field">
                        <span>备注</span>
                        <textarea rows="2" wire:change="updateCell({{ $row->id }}, 'notes', $event.target.value)">{{ $row->notes }}</textarea>
                    </label>
                </div>

                <h3 class="ebom-subtitle">物料信息</h3>
                <dl class="ebom-dl">
                    <dt>分类</dt><dd>{{ $row->material?->category?->name }}</dd>
                    <dt>品牌</dt><dd>{{ $row->material?->brand?->name }}</dd>
                    <dt>规格</dt><dd>{{ $row->material?->spec_text }}</dd>
                    <dt>封装</dt><dd>{{ $row->material?->package }}</dd>
                    <dt>单价</dt><dd>{{ $row->effectiveUnitPrice() === null ? '缺价' : number_format($row->effectiveUnitPrice(), 4) }}</dd>
                </dl>

                <h3 class="ebom-subtitle">关键件 / 供应商</h3>
                <dl class="ebom-dl">
                    <dt>关键件</dt><dd>{{ $row->is_critical ? '是' : '否' }}</dd>
                    <dt>供应商</dt><dd>{{ $row->effectiveSupplierPart()?->supplier?->name ?? '未指定' }}</dd>
                    <dt>供应商编码</dt><dd class="ebom-mono">{{ $row->effectiveSupplierPart()?->spn ?? '—' }}</dd>
                </dl>

                <h3 class="ebom-subtitle">行附件</h3>
                @livewire('ebom-document-panel', [
                    'linkableType' => 'item',
                    'linkableId' => $row->id,
                    'heading' => '该行图纸 / 检验标准',
                    'docType' => 'drawing',
                ], key('doc-panel-item-'.$row->id))

                <div class="ebom-form-actions">
                    <button type="button" class="ebom-link ebom-link-danger" wire:click="deleteRow({{ $row->id }})" wire:confirm="删除该行及其子行？">删除该行</button>
                </div>
            @else
                <div class="ebom-drawer-empty">
                    <p class="ebom-muted">选中一行查看详情</p>
                    <p class="ebom-muted">或用「添加物料」往 BOM 里加东西</p>
                </div>
            @endif
        </aside>
    </div>
</div>