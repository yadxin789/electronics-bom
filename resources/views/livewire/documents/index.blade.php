<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>文件中心</h1>
            <p class="ebom-muted">
                有效 {{ $activeCount }} · 作废 {{ $voidCount }} · 回收站 {{ $trashCount }}；一个文档可挂多个版本，回滚只换指针不复制文件
            </p>
        </div>
        <div class="ebom-page-actions">
            <button type="button" class="ebom-btn" wire:click="downloadSelected">打包下载</button>
            <button type="button" class="ebom-btn ebom-btn-primary" wire:click="toggleUpload">{{ $showUpload ? '收起上传' : '＋ 上传文件' }}</button>
        </div>
    </div>

    @if ($flash)
        <div class="ebom-alert {{ $flashTone === 'warn' ? 'ebom-alert-warn' : 'ebom-alert-ok' }}">{{ $flash }}</div>
    @endif

    @if ($showUpload)
        <section class="ebom-card">
            <h2 class="ebom-card-title">批量上传</h2>
            <div class="ebom-form-grid">
                <label class="ebom-field">
                    <span>文档类型</span>
                    <select class="ebom-select" wire:model="uploadType">
                        @foreach ($types as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="ebom-field">
                    <span>密级</span>
                    <select class="ebom-select" wire:model="uploadLevel">
                        @foreach ($levels as $key => $label)
                            <option value="{{ $key }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="ebom-field">
                    <span>版本说明</span>
                    <input type="text" class="ebom-input" wire:model="uploadNote" placeholder="如 供应商 2026 版规格书">
                </label>
                <label class="ebom-field ebom-field-wide">
                    <span>选择文件（可多选，单文件 ≤ 50 MB）</span>
                    <input type="file" multiple wire:model="uploadFiles">
                    <small class="ebom-muted">支持 PDF / Office / DWG / STEP / 图片 / 压缩包；一个文件生成一个文档的 v1，标题取文件名</small>
                </label>
            </div>
            <div class="ebom-inline">
                <button type="button" class="ebom-btn ebom-btn-primary" wire:click="uploadBatch" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="uploadFiles,uploadBatch">开始入库</span>
                    <span wire:loading wire:target="uploadFiles,uploadBatch">上传中…</span>
                </button>
                @error('uploadFiles.*') <span class="ebom-error">{{ $message }}</span> @enderror
            </div>
        </section>
    @endif

    <div class="ebom-tabs">
        <button type="button" class="ebom-tab {{ $tab === 'list' ? 'is-active' : '' }}" wire:click="setTab('list')">文档清单</button>
        <button type="button" class="ebom-tab {{ $tab === 'recycle' ? 'is-active' : '' }}" wire:click="setTab('recycle')">回收站（{{ $trashCount }}）</button>
    </div>

    @if ($tab === 'recycle')
        <div class="ebom-toolbar">
            <span class="ebom-muted">回收站里的文档不能下载；超过 {{ (int) config('electronics-bom.documents.retention_days', 30) }} 天可物理清理。</span>
            <div class="ebom-inline">
                <button type="button" class="ebom-btn" wire:click="restoreSelected" @disabled($selected === [])>恢复选中</button>
                <button type="button" class="ebom-btn ebom-btn-danger" wire:click="purgeOld" wire:confirm="物理删除回收站中超过保留期的文档？文件将无法恢复。">清理过期</button>
            </div>
        </div>
    @endif

    <section class="ebom-card ebom-table-card">
        <div class="ebom-toolbar">
            <input type="search" class="ebom-input ebom-input-search" placeholder="搜编号 / 标题 / 标签 / 文件名" wire:model.live.debounce.300ms="keyword">
            <select class="ebom-select" wire:model.live="type">
                <option value="">全部类型</option>
                @foreach ($types as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            <select class="ebom-select" wire:model.live="level">
                <option value="">全部密级</option>
                @foreach ($levels as $key => $label)
                    <option value="{{ $key }}">{{ $label }}</option>
                @endforeach
            </select>
            @if ($tab === 'list')
                <select class="ebom-select" wire:model.live="state">
                    <option value="active">有效</option>
                    <option value="void">作废</option>
                    <option value="">全部</option>
                </select>
            @endif
            @if ($tab === 'list')
                <div class="ebom-inline ebom-toolbar-right">
                    <button type="button" class="ebom-link" wire:click="selectAllVisible">全选本页</button>
                    <button type="button" class="ebom-link" wire:click="clearSelection">清空</button>
                    <span class="ebom-muted">已选 {{ count($selected) }}</span>
                    <button type="button" class="ebom-btn ebom-btn-sm" wire:click="voidSelected" @disabled($selected === [])>批量作废</button>
                    <button type="button" class="ebom-btn ebom-btn-sm ebom-btn-danger" wire:click="trashSelected" wire:confirm="把选中文档移入回收站？文件会保留。" @disabled($selected === [])>移入回收站</button>
                </div>
            @endif
        </div>

        <div class="ebom-table-wrap">
            <table class="ebom-table">
                <thead>
                <tr>
                    <th class="ebom-col-check"></th>
                    <th>编号</th>
                    <th>标题</th>
                    <th>类型</th>
                    <th>版本</th>
                    <th>大小</th>
                    <th>密级</th>
                    <th>状态</th>
                    <th>关联对象</th>
                    <th>更新时间</th>
                    <th class="ebom-col-actions">操作</th>
                </tr>
                </thead>
                <tbody>
                @forelse ($documents as $document)
                    <tr class="{{ in_array($document->id, $selected, true) ? 'is-selected' : '' }}">
                        <td><input type="checkbox" @checked(in_array($document->id, $selected, true)) wire:click="toggleSelect({{ $document->id }})"></td>
                        <td class="ebom-mono">{{ $document->code }}</td>
                        <td>
                            <a href="#" wire:click.prevent="preview({{ $document->id }})">{{ $document->title }}</a>
                            @if ($document->tags)<div class="ebom-muted ebom-small">{{ $document->tags }}</div>@endif
                        </td>
                        <td>{{ $document->typeLabel() }}</td>
                        <td class="ebom-mono">v{{ $document->versionLabel() }} <span class="ebom-muted">/{{ $document->version_count }}</span></td>
                        <td class="ebom-mono">{{ $document->sizeText() }}</td>
                        <td><span class="ebom-tag ebom-tag-{{ $document->levelTone() }}">{{ $document->levelLabel() }}</span></td>
                        <td><span class="ebom-tag {{ $document->status === 'active' ? 'ebom-tag-ok' : 'ebom-tag-warn' }}">{{ $document->statusLabel() }}</span></td>
                        <td class="ebom-small">{{ $service->linkSummary($document) }}</td>
                        <td class="ebom-muted ebom-small">{{ $document->updated_at?->format('Y-m-d H:i') }}</td>
                        <td class="ebom-actions-cell">
                            @if ($tab === 'recycle')
                                <button type="button" class="ebom-link" wire:click="$set('selected', [{{ $document->id }}])">选中</button>
                            @else
                                <a class="ebom-link" href="{{ route('ebom.documents.download', ['document' => $document->id]) }}">下载</a>
                                <button type="button" class="ebom-link" wire:click="openVersions({{ $document->id }})">版本</button>
                                <button type="button" class="ebom-link" wire:click="preview({{ $document->id }})">预览</button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="11">
                            <div class="ebom-empty">
                                <div class="ebom-empty-icon">🗂</div>
                                <p>{{ $tab === 'recycle' ? '回收站是空的' : '还没有文档' }}</p>
                                <p class="ebom-muted">规格书、图纸、认证、测试报告、BOM 文件都放这里，再挂到物料或 BOM 行上</p>
                                @if ($tab === 'list')
                                    <button type="button" class="ebom-btn ebom-btn-primary" wire:click="toggleUpload">上传文件</button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
                </tbody>
            </table>
        </div>

        <div class="ebom-pagination">{{ $documents->links() }}</div>
    </section>

    @if ($preview)
        <aside class="ebom-drawer ebom-drawer-open">
            <div class="ebom-drawer-head">
                <div>
                    <h2>{{ $preview->title }}</h2>
                    <p class="ebom-muted ebom-small">
                        {{ $preview->code }} · v{{ $preview->versionLabel() }} · {{ $preview->typeLabel() }} · {{ $preview->levelLabel() }}
                    </p>
                </div>
                <button type="button" class="ebom-drawer-close" wire:click="preview({{ $preview->id }})">×</button>
            </div>
            <div class="ebom-drawer-body">
                @php($version = $preview->currentVersion)
                @if ($version && $version->isPreviewable())
                    <iframe class="ebom-preview-frame" src="{{ route('ebom.documents.preview', ['document' => $preview->id]) }}" title="{{ $preview->title }}"></iframe>
                @elseif ($version)
                    <div class="ebom-preview-fallback">
                        <p>该类型不支持在线预览（{{ strtoupper($version->extension()) }}）。</p>
                        <a class="ebom-btn ebom-btn-primary" href="{{ route('ebom.documents.download', ['document' => $preview->id]) }}">下载查看</a>
                    </div>
                @else
                    <p class="ebom-muted">还没有任何版本文件。</p>
                @endif

                <dl class="ebom-dl ebom-mt">
                    <dt>文件名</dt><dd>{{ $version?->original_name ?? '—' }}</dd>
                    <dt>大小</dt><dd>{{ $preview->sizeText() }}</dd>
                    <dt>校验</dt><dd class="ebom-mono ebom-small">{{ \Illuminate\Support\Str::limit((string) $version?->checksum, 24) ?: '—' }}</dd>
                    <dt>上传人</dt><dd>#{{ $version?->uploaded_by ?? '—' }}</dd>
                    <dt>上传时间</dt><dd>{{ $version?->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    <dt>关联</dt><dd class="ebom-small">{{ $service->linkSummary($preview) }}</dd>
                    <dt>版本数</dt><dd>{{ $preview->version_count }}</dd>
                </dl>

                @if ($preview->description)
                    <p class="ebom-muted">{{ $preview->description }}</p>
                @endif
            </div>
            <div class="ebom-drawer-foot">
                <a class="ebom-btn ebom-btn-primary" href="{{ route('ebom.documents.download', ['document' => $preview->id]) }}">下载当前版本</a>
                <button type="button" class="ebom-btn" wire:click="openVersions({{ $preview->id }})">版本历史</button>
            </div>
        </aside>
    @endif

    @if ($versionDoc)
        <aside class="ebom-drawer ebom-drawer-open">
            <div class="ebom-drawer-head">
                <div>
                    <h2>版本历史 · {{ $versionDoc->title }}</h2>
                    <p class="ebom-muted ebom-small">{{ $versionDoc->code }} · 共 {{ $versionDoc->versions->count() }} 个版本</p>
                </div>
                <button type="button" class="ebom-drawer-close" wire:click="openVersions({{ $versionDoc->id }})">×</button>
            </div>
            <div class="ebom-drawer-body">
                <button type="button" class="ebom-btn ebom-btn-sm" wire:click="toggleNewVersion">{{ $showNewVersion ? '收起' : '＋ 上传新版本' }}</button>

                @if ($showNewVersion)
                    <div class="ebom-inline ebom-mt">
                        <input type="file" wire:model="newVersionFile">
                        <input type="text" class="ebom-input" placeholder="版本说明（可选）" wire:model="newVersionNote">
                        <button type="button" class="ebom-btn ebom-btn-primary ebom-btn-sm" wire:click="addVersion({{ $versionDoc->id }})">上传</button>
                    </div>
                    @error('newVersionFile') <div class="ebom-error">{{ $message }}</div> @enderror
                @endif

                <table class="ebom-table ebom-mt">
                    <thead><tr><th>版本</th><th>文件名</th><th>大小</th><th>时间</th><th></th></tr></thead>
                    <tbody>
                    @foreach ($versionDoc->versions as $version)
                        <tr class="{{ $version->is_current ? 'is-selected' : '' }}">
                            <td class="ebom-mono">v{{ $version->version_no }} @if ($version->is_current)<span class="ebom-tag ebom-tag-ok">当前</span>@endif</td>
                            <td class="ebom-small">{{ $version->original_name }}</td>
                            <td class="ebom-mono ebom-small">{{ $version->sizeText() }}</td>
                            <td class="ebom-muted ebom-small">{{ $version->created_at?->format('m-d H:i') }}</td>
                            <td class="ebom-actions-cell">
                                <a class="ebom-link" href="{{ route('ebom.documents.download', ['document' => $versionDoc->id, 'version' => $version->id]) }}">下载</a>
                                @unless ($version->is_current)
                                    <button type="button" class="ebom-link" wire:click="rollback({{ $versionDoc->id }}, {{ $version->id }})" wire:confirm="把 v{{ $version->version_no }} 设为当前版本？">回滚</button>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </aside>
    @endif
</div>