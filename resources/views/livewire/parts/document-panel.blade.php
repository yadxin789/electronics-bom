<div class="ebom-doc-panel">
    <div class="ebom-doc-panel-head">
        <h3>{{ $heading }}</h3>
        <div class="ebom-inline">
            <button type="button" class="ebom-btn ebom-btn-sm" wire:click="toggleAttach">{{ $showAttach ? '收起挂载' : '挂载已有文件' }}</button>
            <a class="ebom-btn ebom-btn-sm" href="{{ route('ebom.documents.index') }}" target="_blank">文件中心</a>
        </div>
    </div>

    @if ($flash)
        <div class="ebom-alert ebom-alert-ok">{{ $flash }}</div>
    @endif

    <div class="ebom-inline ebom-doc-upload">
        <select class="ebom-select" wire:model="docType">
            @foreach ($types as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </select>
        <input type="file" wire:model="file" wire:key="ebom-doc-panel-file-{{ $linkableType }}-{{ $linkableId }}">
        <span wire:loading wire:target="file" class="ebom-muted">上传中…</span>
        @error('file') <span class="ebom-error">{{ $message }}</span> @enderror
    </div>

    @if ($showAttach)
        <div class="ebom-doc-attach">
            <input type="text" class="ebom-input" placeholder="按编号 / 标题搜文件中心" wire:model.live.debounce.300ms="attachKeyword">
            <ul class="ebom-doc-candidates">
                @forelse ($candidates as $candidate)
                    <li>
                        <span><span class="ebom-mono">{{ $candidate->code }}</span> {{ $candidate->title }}</span>
                        <button type="button" class="ebom-link" wire:click="attach({{ $candidate->id }})">挂载</button>
                    </li>
                @empty
                    <li class="ebom-muted">没有可挂载的文档（已挂载的不会重复出现）</li>
                @endforelse
            </ul>
        </div>
    @endif

    <table class="ebom-table">
        <thead><tr><th>文件</th><th>类型</th><th>版本</th><th>大小</th><th>上传时间</th><th></th></tr></thead>
        <tbody>
        @forelse ($links as $link)
            @php($document = $link->document)
            <tr>
                <td>
                    <a href="{{ route('ebom.documents.download', ['document' => $document->id]) }}">{{ $document->title }}</a>
                    <div class="ebom-muted ebom-small">{{ $document->code }} · {{ $document->currentVersion?->original_name }}</div>
                </td>
                <td>{{ $document->typeLabel() }}</td>
                <td class="ebom-mono">v{{ $document->versionLabel() }}</td>
                <td class="ebom-mono ebom-small">{{ $document->sizeText() }}</td>
                <td class="ebom-muted ebom-small">{{ $document->currentVersion?->created_at?->format('Y-m-d H:i') }}</td>
                <td class="ebom-actions-cell">
                    <a class="ebom-link" href="{{ route('ebom.documents.preview', ['document' => $document->id]) }}" target="_blank">预览</a>
                    <button type="button" class="ebom-link ebom-link-danger" wire:click="detach({{ $link->id }})" wire:confirm="解除与该对象的关联？文件仍保留在文件中心。">解绑</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="ebom-muted">还没有关联文件。可直接上传，或从文件中心挂载已有文档。</td></tr>
        @endforelse
        </tbody>
    </table>
</div>