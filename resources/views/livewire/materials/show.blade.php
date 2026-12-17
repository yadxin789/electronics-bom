<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <p class="ebom-breadcrumb">
                <a href="{{ route('ebom.materials.index') }}">物料</a> /
                {{ $material->category?->name ?? '未分类' }}
            </p>
            <h1>
                {{ $material->name }}
                <span class="ebom-mono ebom-title-code">{{ $material->display_part_number }}</span>
            </h1>
            <p class="ebom-muted">
                {{ $material->spec_text ?: '暂无规格描述' }}
                @if ($material->is_critical)<span class="ebom-tag ebom-tag-danger">关键件</span>@endif
                @if ($material->code_locked)<span class="ebom-tag">料号锁定</span>@endif
            </p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn" href="{{ route('ebom.materials.index') }}">返回列表</a>
            <a class="ebom-btn ebom-btn-primary" href="{{ route('ebom.materials.edit', ['material' => $material->id]) }}">编辑物料</a>
        </div>
    </div>

    <div class="ebom-tabs">
        @foreach (['overview' => '概览', 'codes' => '条码与编码', 'suppliers' => '供应商 / MPN', 'whereused' => '被使用', 'files' => '附件'] as $key => $label)
            <button type="button" class="ebom-tab {{ $tab === $key ? 'is-active' : '' }}" wire:click="setTab('{{ $key }}')">{{ $label }}</button>
        @endforeach
    </div>

    @if ($tab === 'overview')
        <div class="ebom-grid-2">
            <section class="ebom-card">
                <h2 class="ebom-card-title">基本信息</h2>
                <dl class="ebom-dl">
                    <dt>料号</dt><dd class="ebom-mono">{{ $material->display_part_number }}</dd>
                    <dt>分类</dt><dd>{{ $material->category?->name ?? '—' }}</dd>
                    <dt>品牌</dt><dd>{{ $material->brand?->name ?? '—' }}</dd>
                    <dt>封装 / 尺寸</dt><dd>{{ $material->package ?: '—' }}</dd>
                    <dt>单位</dt><dd>{{ $material->unit }}</dd>
                    <dt>物料类型</dt><dd>{{ \ElectronicsBom\Models\Material::TYPES[$material->material_type] ?? $material->material_type }}</dd>
                    <dt>生命周期</dt><dd>{{ ['sample' => '试样', 'production' => '量产', 'obsolete' => '停用', 'discontinued' => '淘汰'][$material->lifecycle] ?? $material->lifecycle }}</dd>
                    <dt>重量</dt><dd>{{ $material->weight ? $material->weight.' '.$material->weight_unit : '—' }}</dd>
                    <dt>MOQ</dt><dd>{{ $material->moq ?: '—' }}</dd>
                    <dt>采购周期</dt><dd>{{ $material->lead_time_days ? $material->lead_time_days.' 天' : '—' }}</dd>
                </dl>
            </section>

            <section class="ebom-card">
                <h2 class="ebom-card-title">合规与供应</h2>
                <dl class="ebom-dl">
                    <dt>RoHS</dt><dd>{{ \ElectronicsBom\Models\Material::COMPLIANCE[$material->rohs] ?? '—' }}</dd>
                    <dt>REACH</dt><dd>{{ \ElectronicsBom\Models\Material::COMPLIANCE[$material->reach] ?? '—' }}</dd>
                    <dt>卤素</dt><dd>{{ \ElectronicsBom\Models\Material::COMPLIANCE[$material->halogen] ?? '—' }}</dd>
                    <dt>主供应商</dt><dd>{{ $material->defaultSupplier?->name ?? '—' }}</dd>
                    <dt>已登记供应商</dt><dd>{{ $material->supplierParts->count() }} 家</dd>
                    <dt>已登记 MPN</dt><dd>{{ $material->mpns->count() }} 个</dd>
                    <dt>条码</dt><dd>{{ $material->barcodes->count() }} 个</dd>
                </dl>
                @if ($material->notes)
                    <h3 class="ebom-subtitle">备注</h3>
                    <p class="ebom-muted">{{ $material->notes }}</p>
                @endif
            </section>
        </div>
    @endif

    @if ($tab === 'codes')
        <section class="ebom-card">
            <h2 class="ebom-card-title">条码</h2>
            <div class="ebom-inline ebom-barcode-form">
                <input type="text" class="ebom-input" placeholder="扫描或输入条码" wire:model="newBarcode">
                <select class="ebom-select" wire:model="newBarcodeType">
                    <option value="code128">Code128</option>
                    <option value="ean13">EAN13</option>
                    <option value="upca">UPC-A</option>
                    <option value="qr">QR</option>
                    <option value="manufacturer">厂商码</option>
                </select>
                <select class="ebom-select" wire:model="newBarcodeSource">
                    <option value="manufacturer">生产厂家</option>
                    <option value="supplier">供应商</option>
                    <option value="internal">内部</option>
                </select>
                <button type="button" class="ebom-btn ebom-btn-primary" wire:click="addBarcode">添加</button>
            </div>
            @error('newBarcode') <div class="ebom-alert ebom-alert-danger">{{ $message }}</div> @enderror

            <table class="ebom-table">
                <thead><tr><th>条码</th><th>类型</th><th>来源</th><th>主码</th><th></th></tr></thead>
                <tbody>
                @forelse ($material->barcodes as $barcode)
                    <tr>
                        <td class="ebom-mono">{{ $barcode->value }}</td>
                        <td>{{ strtoupper($barcode->type) }}</td>
                        <td>{{ ['manufacturer' => '生产厂家', 'supplier' => '供应商', 'internal' => '内部'][$barcode->source] ?? $barcode->source }}</td>
                        <td>@if ($barcode->is_primary)<span class="ebom-tag ebom-tag-ok">主码</span>@endif</td>
                        <td class="ebom-actions-cell">
                            @unless ($barcode->is_primary)
                                <button type="button" class="ebom-link" wire:click="setPrimary({{ $barcode->id }})">设为主码</button>
                            @endunless
                            <button type="button" class="ebom-link ebom-link-danger" wire:click="deleteBarcode({{ $barcode->id }})" wire:confirm="删除该条码？">删除</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="ebom-muted">还没有条码，扫码枪录入后可用于收货与全局限搜。</td></tr>
                @endforelse
                </tbody>
            </table>

            <h2 class="ebom-card-title ebom-mt">历史料号（别名）</h2>
            <table class="ebom-table">
                <thead><tr><th>旧料号</th><th>来源系统</th><th>说明</th></tr></thead>
                <tbody>
                @forelse ($material->aliases as $alias)
                    <tr>
                        <td class="ebom-mono">{{ $alias->alias }}</td>
                        <td>{{ $alias->source_system ?: '—' }}</td>
                        <td class="ebom-muted">{{ $alias->note }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="ebom-muted">无历史料号。迁移旧系统时可在此登记，保证老 BOM 仍能搜到。</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    @endif

    @if ($tab === 'suppliers')
        <section class="ebom-card">
            <h2 class="ebom-card-title">供应商料号（SPN）</h2>
            <table class="ebom-table">
                <thead><tr><th>供应商</th><th>供应商编码</th><th>供应商料号 SPN</th><th>MOQ</th><th>交期</th><th>包装量</th><th>主供</th></tr></thead>
                <tbody>
                @forelse ($material->supplierParts as $part)
                    <tr>
                        <td>{{ $part->supplier?->name ?? '—' }}</td>
                        <td class="ebom-mono">{{ $part->supplier?->code }}</td>
                        <td class="ebom-mono">{{ $part->spn }}</td>
                        <td>{{ $part->moq ?: '—' }}</td>
                        <td>{{ $part->lead_time_days ? $part->lead_time_days.' 天' : '—' }}</td>
                        <td>{{ $part->pack_qty ?: '—' }}</td>
                        <td>@if ($part->is_primary)<span class="ebom-tag ebom-tag-ok">主供</span>@endif</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="ebom-muted">尚未登记供应商料号。</td></tr>
                @endforelse
                </tbody>
            </table>

            <h2 class="ebom-card-title ebom-mt">制造商型号（MPN）</h2>
            <table class="ebom-table">
                <thead><tr><th>制造商</th><th>MPN</th><th>状态</th></tr></thead>
                <tbody>
                @forelse ($material->mpns as $mpn)
                    <tr>
                        <td>{{ $mpn->manufacturer?->name ?? '—' }}</td>
                        <td class="ebom-mono">{{ $mpn->mpn }}</td>
                        <td>{{ $mpn->status ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="ebom-muted">尚未登记 MPN。</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    @endif

    @if ($tab === 'whereused')
        <section class="ebom-card">
            <h2 class="ebom-card-title">被哪些 BOM 使用（最多 50 条）</h2>
            <table class="ebom-table">
                <thead><tr><th>BOM / 项目</th><th>位号</th><th>用量</th><th>损耗率</th></tr></thead>
                <tbody>
                @forelse ($whereUsed as $item)
                    <tr>
                        <td>{{ $item->project?->name ?? '—' }}</td>
                        <td class="ebom-mono">{{ implode(', ', (array) $item->designators) }}</td>
                        <td>{{ $item->quantity }} {{ $item->unit }}</td>
                        <td>{{ $item->attrition }}%</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="ebom-muted">该物料尚未被任何 BOM 引用。</td></tr>
                @endforelse
                </tbody>
            </table>
        </section>
    @endif

    @if ($tab === 'files')
        <section class="ebom-card">
            @livewire('ebom-document-panel', [
                'linkableType' => 'material',
                'linkableId' => $material->id,
                'heading' => '物料文件（规格书 / 图纸 / 认证 / 测试报告）',
                'docType' => 'spec',
            ], key('doc-panel-material-'.$material->id))

            @if ($attachments->isNotEmpty())
                <h3 class="ebom-subtitle ebom-mt">历史附件（v0.4 上传，可在文件中心迁移补版本）</h3>
                <table class="ebom-table">
                    <thead><tr><th>文件</th><th>类型</th><th>大小</th><th>上传时间</th></tr></thead>
                    <tbody>
                    @foreach ($attachments as $file)
                        <tr>
                            <td>{{ $file->original_name }}</td>
                            <td>{{ \ElectronicsBom\Models\Attachment::SPEC === $file->category ? '规格书' : $file->category }}</td>
                            <td class="ebom-mono">{{ number_format(($file->size ?? 0) / 1024, 1) }} KB</td>
                            <td class="ebom-muted">{{ $file->created_at?->format('Y-m-d H:i') }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            @endif
        </section>
    @endif
</div>