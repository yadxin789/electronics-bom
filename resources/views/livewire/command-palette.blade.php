<div
    x-data
    @keydown.window.ctrl.k.prevent="$wire.open()"
    @keydown.window.meta.k.prevent="$wire.open()"
    @keydown.window.escape="$wire.close()"
>
    @if ($open)
        <div class="ebom-palette-mask" wire:click="close"></div>
        <div class="ebom-palette" role="dialog" aria-label="命令面板">
            <div class="ebom-palette-input">
                <span class="ebom-palette-icon">⌘K</span>
                <input
                    type="text"
                    wire:model.live.debounce.120ms="q"
                    placeholder="搜料号 / 名称 / 条码，或直接跳转页面…"
                    autofocus
                    @keydown.arrow-down.prevent="$wire.move(1)"
                    @keydown.arrow-up.prevent="$wire.move(-1)"
                    @keydown.enter.prevent="$wire.choose()"
                >
                <button type="button" class="ebom-palette-esc" wire:click="close">Esc</button>
            </div>

            <div class="ebom-palette-body">
                @if ($commands !== [])
                    <div class="ebom-palette-group">快捷操作</div>
                    @foreach ($commands as $index => $command)
                        <a class="ebom-palette-item {{ $cursor === $index ? 'is-active' : '' }}"
                           href="{{ $command['url'] }}"
                           wire:key="palette-command-{{ $index }}">
                            <span class="ebom-palette-label">{{ $command['label'] }}</span>
                            <span class="ebom-palette-hint">{{ $command['hint'] }}</span>
                        </a>
                    @endforeach
                @endif

                @if ($materials !== [])
                    <div class="ebom-palette-group">物料</div>
                    @foreach ($materials as $index => $material)
                        @php($position = count($commands) + $index)
                        <a class="ebom-palette-item {{ $cursor === $position ? 'is-active' : '' }}"
                           href="{{ route('ebom.materials.show', ['material' => $material['id']]) }}"
                           wire:key="palette-material-{{ $material['id'] }}">
                            <span class="ebom-palette-label">
                                <span class="ebom-mono">{{ $material['display_part_number'] }}</span>
                                {{ $material['name'] }}
                            </span>
                            <span class="ebom-palette-hint">{{ $material['brand'] ?? $material['category'] ?? '' }}</span>
                        </a>
                    @endforeach
                @endif

                @if ($commands === [] && $materials === [])
                    <div class="ebom-palette-empty">
                        没有匹配结果。试试料号片段、物料名称，或输入「新建」跳到新建物料。
                    </div>
                @endif
            </div>

            <div class="ebom-palette-foot">
                <span>↑↓ 选择 · Enter 打开 · Esc 关闭</span>
                <a href="{{ route('ebom.search', ['q' => $q]) }}">查看全部搜索结果</a>
            </div>
        </div>
    @endif
</div>