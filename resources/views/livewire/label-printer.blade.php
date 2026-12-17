<div class="ebom-page ebom-label-page">
    <div class="ebom-page-head ebom-no-print">
        <div>
            <p class="ebom-breadcrumb"><a href="{{ route('ebom.materials.index') }}">物料列表</a> / 标签打印</p>
            <h1>物料标签打印</h1>
            <p class="ebom-muted">选规格 → 加物料 → 打印。标签用 Code128 + QR 双码，扫码枪与手机都能识别；每次打印都留痕。</p>
        </div>
        <div class="ebom-page-actions">
            <a class="ebom-btn" href="{{ route('ebom.materials.index') }}">返回物料列表</a>
            <button type="button" class="ebom-btn ebom-btn-primary" wire:click="print"
                    x-on:click="$wire.print().then(() => window.print())">打印 {{ count($labels) * max(1, $copies) }} 张</button>
        </div>
    </div>

    @if ($flash)
        <div class="ebom-alert {{ $flashTone === 'warn' ? 'ebom-alert-warn' : 'ebom-alert-ok' }} ebom-no-print">{{ $flash }}</div>
    @endif

    <section class="ebom-card ebom-no-print">
        <div class="ebom-toolbar">
            <label class="ebom-inline">
                规格
                <select class="ebom-select" wire:model.live="template">
                    @foreach ($sizes as $key => [$w, $h])
                        <option value="{{ $key }}">{{ $w }}×{{ $h }} mm</option>
                    @endforeach
                </select>
            </label>
            <label class="ebom-inline">
                份数
                <input type="number" min="1" max="200" class="ebom-input-inline" wire:model="copies">
            </label>
            <span class="ebom-toolbar-spacer"></span>
            <span class="ebom-muted ebom-small">今日已打印 {{ (int) $printedToday }} 张</span>
            @if (count($labels))
                <button type="button" class="ebom-link ebom-link-danger" wire:click="clear">清空</button>
            @endif
        </div>

        <div class="ebom-label-picker">
            <input type="search" class="ebom-input" placeholder="搜料号 / 名称添加…" wire:model.live.debounce.300ms="keyword">
            @if ($results->isNotEmpty())
                <ul class="ebom-label-results">
                    @foreach ($results as $material)
                        <li>
                            <span class="ebom-mono">{{ $material->display_part_number }}</span>
                            <span>{{ $material->name }}</span>
                            <span class="ebom-muted ebom-small">{{ $material->category?->name }}</span>
                            <button type="button" class="ebom-link" wire:click="add({{ $material->id }})">添加</button>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (count($labels))
                <div class="ebom-chips">
                    @foreach ($labels as $label)
                        <span class="ebom-chip">
                            {{ $label['material']->display_part_number }}
                            <button type="button" wire:click="remove({{ $label['material']->id }})" aria-label="移除">×</button>
                        </span>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @push('styles')
        <style>
            @page { size: A4 portrait; margin: 8mm; }
            @media print {
                .ebom-no-print { display: none !important; }
                .ebom-label-page { padding: 0 !important; }
            }
        </style>
    @endpush

    <section class="ebom-label-sheet">
        @forelse ($labels as $label)
            @for ($copy = 0; $copy < max(1, (int) $copies); $copy++)
                <div class="ebom-label ebom-label-{{ $template }}" style="--label-w: {{ $size[0] }}mm; --label-h: {{ $size[1] }}mm;">
                    @if ($template === '40x30')
                        <div class="ebom-label-compact">
                            <div class="ebom-label-part">{{ $label['material']->display_part_number }}</div>
                            <div class="ebom-label-qr">{!! $label['qr'] !!}</div>
                        </div>
                    @else
                        <div class="ebom-label-head">
                            <div>
                                <div class="ebom-label-part">{{ $label['material']->display_part_number }}</div>
                                <div class="ebom-label-name">{{ \Illuminate\Support\Str::limit($label['material']->name, $template === '50x30' ? 18 : 26) }}</div>
                            </div>
                            @if ($template === '70x50')
                                <div class="ebom-label-qr">{!! $label['qr'] !!}</div>
                            @endif
                        </div>
                        <div class="ebom-label-code">{!! $label['code128'] !!}</div>
                        @if ($template === '70x50')
                            <div class="ebom-label-meta">
                                <span>{{ $label['material']->category?->name ?? '未分类' }}</span>
                                <span>{{ $label['material']->brand?->name }}</span>
                                <span>{{ $label['material']->defaultSupplier?->name }}</span>
                                <span>打印 {{ now()->format('Y-m-d') }}</span>
                            </div>
                        @endif
                    @endif
                </div>
            @endfor
        @empty
            <div class="ebom-empty ebom-no-print">
                <div class="ebom-empty-icon">▣</div>
                <p>还没有要打印的物料</p>
                <p class="ebom-muted">在上面搜索料号或名称，点「添加」；也可以从物料列表勾选后点标签打印</p>
            </div>
        @endforelse
    </section>
</div>