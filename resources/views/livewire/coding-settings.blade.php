<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>编码规则</h1>
            <p class="ebom-muted">料号格式 <strong class="ebom-mono">大类(2) + 中类(2) + 小类(2) + 流水(6)</strong>，例如 <span class="ebom-mono">EL-01-02-000317</span>。流水号按中类独立递增，删号不复用。</p>
        </div>
    </div>

    @if ($message)
        <div class="ebom-alert ebom-alert-ok">{{ $message }}</div>
    @endif

    <div class="ebom-split-rev">
        <section class="ebom-card ebom-table-card">
            <table class="ebom-table">
                <thead><tr><th>大类</th><th>中类</th><th>已用</th><th>下一号段（小类待定）</th></tr></thead>
                <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <td>{{ $row['category']->parent?->name }}</td>
                        <td>{{ $row['category']->code }} {{ $row['category']->name }}</td>
                        <td>{{ number_format($row['used']) }}</td>
                        <td class="ebom-mono">{{ $row['next'] }}</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <aside class="ebom-card">
            <h2 class="ebom-card-title">号段预留</h2>
            <p class="ebom-muted">为线下批量建料或外部系统对接预留连续号段，避免并发抢号。</p>
            <div class="ebom-form-stack">
                <label class="ebom-field">
                    <span>选择中类</span>
                    <select wire:model="categoryId">
                        <option value="">请选择…</option>
                        @foreach ($options as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('categoryId') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>

                <label class="ebom-field">
                    <span>预留数量</span>
                    <input type="number" min="1" max="100" wire:model="count">
                </label>

                <div class="ebom-form-actions">
                    <button type="button" class="ebom-btn" wire:click="preview">预览 5 个</button>
                    <button type="button" class="ebom-btn ebom-btn-primary" wire:click="reserve">确认预留</button>
                </div>
            </div>

            @if ($reserved)
                <h3 class="ebom-subtitle">已预留</h3>
                <ul class="ebom-code-list">
                    @foreach ($reserved as $code)
                        <li class="ebom-mono">{{ preg_replace('/^([A-Z]{2})(\d{2})(\d{2})(\d{6})$/', '$1-$2-$3-$4', $code) }}</li>
                    @endforeach
                </ul>
            @endif
        </aside>
    </div>
</div>