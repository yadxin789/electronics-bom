<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <p class="ebom-breadcrumb"><a href="{{ route('ebom.workbench') }}">工作台</a> / 系统设置</p>
            <h1>系统设置</h1>
            <p class="ebom-muted">这里改的是宿主实际生效的参数：存储上限、搜索驱动、标签默认值、六项功能开关。保存后下一次请求生效。</p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn" href="{{ route('ebom.settings.coding') }}">编码规则</a>
            <button type="button" class="ebom-btn ebom-btn-primary" wire:click="save">保存设置</button>
        </div>
    </div>

    @if ($flash)
        <div class="ebom-alert {{ $flashTone === 'warn' ? 'ebom-alert-warn' : 'ebom-alert-ok' }}">{{ $flash }}</div>
    @endif

    <div class="ebom-grid-2">
        <section class="ebom-card">
            <h2 class="ebom-card-title">存储与文档</h2>
            <div class="ebom-form-grid">
                <label class="ebom-field">
                    <span>单文件上限（MB）</span>
                    <input type="number" min="1" max="512" wire:model="maxMb">
                    @error('maxMb') <small class="ebom-field-error">{{ $message }}</small> @enderror
                    <small class="ebom-muted">当前生效 {{ number_format(((int) $uploadBytes) / 1024 / 1024, 1) }} MB</small>
                </label>
                <label class="ebom-field">
                    <span>回收站保留天数</span>
                    <input type="number" min="1" max="3650" wire:model="retentionDays">
                    @error('retentionDays') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
                <label class="ebom-field">
                    <span>文件存储盘</span>
                    <input type="text" value="{{ $storagePath }}" disabled>
                </label>
                <label class="ebom-field">
                    <span>搜索驱动</span>
                    <select wire:model="searchDriver">
                        @foreach ($drivers as $driver)
                            <option value="{{ $driver }}">{{ ['auto' => 'auto（优先全文索引，失败回落 LIKE）', 'fts' => 'fts（SQLite FTS5 / MySQL FULLTEXT）', 'like' => 'like（兼容模式，慢）'][$driver] ?? $driver }}</option>
                        @endforeach
                    </select>
                    @error('searchDriver') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
            </div>
        </section>

        <section class="ebom-card">
            <h2 class="ebom-card-title">标签默认值</h2>
            <div class="ebom-form-grid">
                <label class="ebom-field">
                    <span>默认规格</span>
                    <select wire:model="labelTemplate">
                        <option value="70x50">70×50 mm（含 QR + 分类/品牌/供应商）</option>
                        <option value="50x30">50×30 mm（Code128 + 料号/名称）</option>
                        <option value="40x30">40×30 mm（QR + 料号，最小贴纸）</option>
                    </select>
                </label>
                <label class="ebom-field">
                    <span>默认份数</span>
                    <input type="number" min="1" max="200" wire:model="labelCopies">
                    @error('labelCopies') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>
                <label class="ebom-field ebom-field-wide">
                    <span>打印行为</span>
                    <label class="ebom-inline"><input type="checkbox" wire:model="autoPrint">标签页打开后直接唤起打印对话框</label>
                </label>
                <div class="ebom-field">
                    <span>&nbsp;</span>
                    <a class="ebom-btn" href="{{ route('ebom.labels') }}">去标签打印</a>
                </div>
            </div>
        </section>
    </div>

    <section class="ebom-card">
        <h2 class="ebom-card-title">功能开关</h2>
        <p class="ebom-muted ebom-small">关掉的功能不注册路由与菜单，数据保留；重新打开即恢复。</p>
        <div class="ebom-toggle-grid">
            @foreach (['alternates' => '替代料', 'ecn' => '变更管理（ECN）', 'specs' => '规格书/附件', 'quotes' => '阶梯报价', 'material_library' => '物料库与导入', 'excel_export' => '导入导出'] as $key => $label)
                <label class="ebom-toggle">
                    <input type="checkbox" wire:model="features.{{ $key }}">
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </section>

    <section class="ebom-card ebom-table-card">
        <div class="ebom-card-head">
            <h2 class="ebom-card-title">料号编码规则</h2>
            <a class="ebom-link" href="{{ route('ebom.settings.coding') }}">去调整 / 预览</a>
        </div>
        @if ($rules->isEmpty())
            <div class="ebom-empty">
                <div class="ebom-empty-icon">⌗</div>
                <p>还没有编码规则</p>
                <p class="ebom-muted">去「编码规则」页按中类配置前缀与流水位数</p>
            </div>
        @else
            <div class="ebom-table-wrap">
                <table class="ebom-table">
                    <thead><tr><th>中类</th><th>前缀</th><th>流水位数</th><th>下一号</th><th>示例</th></tr></thead>
                    <tbody>
                    @foreach ($rules as $rule)
                        <tr>
                            <td>{{ $rule->category?->name ?? $rule->category_id }}</td>
                            <td class="ebom-mono">{{ $rule->prefix }}</td>
                            <td>{{ $rule->serial_length }}</td>
                            <td class="ebom-mono">{{ $rule->next_serial }}</td>
                            <td class="ebom-mono">{{ $rule->prefix }}{{ str_pad((string) $rule->next_serial, (int) $rule->serial_length, '0', STR_PAD_LEFT) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</div>