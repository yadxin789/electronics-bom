<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>版本对比</h1>
            <p class="ebom-muted">选两个快照，绿色 = 新增、红色 = 删除、黄色 = 参数/成本变化；快照被改动过会拒绝对比。</p>
        </div>
        <div class="ebom-page-actions">
            <button type="button" class="ebom-btn" wire:click="exportDiff">导出差异清单</button>
        </div>
    </div>

    <section class="ebom-card">
        <div class="ebom-toolbar ebom-compare-picker">
            <label class="ebom-field">
                <span>基准版本</span>
                <select wire:model.live="fromId">
                    <option value="">选择快照</option>
                    @foreach ($snapshots as $snapshot)
                        <option value="{{ $snapshot->id }}">{{ $snapshot->version }} · {{ $snapshot->created_at?->format('Y-m-d H:i') }}</option>
                    @endforeach
                </select>
            </label>
            <span class="ebom-compare-arrow">→</span>
            <label class="ebom-field">
                <span>对比版本</span>
                <select wire:model.live="toId">
                    <option value="">选择快照</option>
                    @foreach ($snapshots as $snapshot)
                        <option value="{{ $snapshot->id }}">{{ $snapshot->version }} · {{ $snapshot->created_at?->format('Y-m-d H:i') }}</option>
                    @endforeach
                </select>
            </label>
        </div>

        @if ($error)
            <div class="ebom-alert ebom-alert-warn">{{ $error }}</div>
        @endif
        @if (session('ebom.error'))
            <div class="ebom-alert ebom-alert-warn">{{ session('ebom.error') }}</div>
        @endif

        @if ($snapshots->isEmpty())
            <div class="ebom-empty">
                <div class="ebom-empty-icon">⇄</div>
                <p>还没有可对比的快照</p>
                <p class="ebom-muted">工程发布一次，或变更单生效一次，就会生成一个只读快照</p>
            </div>
        @elseif (empty($diff))
            <p class="ebom-muted">选择基准版本与对比版本后自动显示差异。</p>
        @endif
    </section>

    @if (! empty($diff))
        @php($counts = ['added' => count($diff['added']), 'removed' => count($diff['removed']), 'changed' => count($diff['changed']), 'cost_changed' => count($diff['cost_changed'])])
        <div class="ebom-diff-stats">
            <span class="ebom-diff-stat is-add">新增 <strong>{{ $counts['added'] }}</strong></span>
            <span class="ebom-diff-stat is-del">删除 <strong>{{ $counts['removed'] }}</strong></span>
            <span class="ebom-diff-stat is-mod">参数变更 <strong>{{ $counts['changed'] }}</strong></span>
            <span class="ebom-diff-stat is-cost">成本变化 <strong>{{ $counts['cost_changed'] }}</strong></span>
        </div>

        @if ($counts['added'] > 0)
            <section class="ebom-card ebom-table-card">
                <h2 class="ebom-card-title">新增条目</h2>
                <table class="ebom-table ebom-diff-table">
                    <thead><tr><th>层级</th><th>行号</th><th>位号</th><th>物料</th><th>用量</th><th>单价</th><th>损耗</th></tr></thead>
                    <tbody>
                    @foreach ($diff['added'] as $item)
                        <tr class="is-add">
                            <td class="ebom-level">L{{ $item['level'] ?? 1 }}</td>
                            <td class="ebom-mono">{{ $item['line_no'] ?? '' }}</td>
                            <td class="ebom-mono">{{ implode(',', (array) ($item['designators'] ?? [])) }}</td>
                            <td>{{ $names[(int) ($item['material_id'] ?? 0)] ?? ('#'.($item['material_id'] ?? '')) }}</td>
                            <td>{{ $item['quantity'] ?? '' }} {{ $item['unit'] ?? '' }}</td>
                            <td class="ebom-mono">{{ $item['unit_price'] ?? '—' }}</td>
                            <td>{{ $item['attrition'] ?? 0 }}%</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if ($counts['removed'] > 0)
            <section class="ebom-card ebom-table-card">
                <h2 class="ebom-card-title">删除条目</h2>
                <table class="ebom-table ebom-diff-table">
                    <thead><tr><th>层级</th><th>行号</th><th>位号</th><th>物料</th><th>用量</th><th>单价</th><th>损耗</th></tr></thead>
                    <tbody>
                    @foreach ($diff['removed'] as $item)
                        <tr class="is-del">
                            <td class="ebom-level">L{{ $item['level'] ?? 1 }}</td>
                            <td class="ebom-mono">{{ $item['line_no'] ?? '' }}</td>
                            <td class="ebom-mono">{{ implode(',', (array) ($item['designators'] ?? [])) }}</td>
                            <td>{{ $names[(int) ($item['material_id'] ?? 0)] ?? ('#'.($item['material_id'] ?? '')) }}</td>
                            <td>{{ $item['quantity'] ?? '' }} {{ $item['unit'] ?? '' }}</td>
                            <td class="ebom-mono">{{ $item['unit_price'] ?? '—' }}</td>
                            <td>{{ $item['attrition'] ?? 0 }}%</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endif

        @if ($counts['changed'] > 0 || $counts['cost_changed'] > 0)
            <section class="ebom-card ebom-table-card">
                <h2 class="ebom-card-title">参数与成本变化</h2>
                <table class="ebom-table ebom-diff-table">
                    <thead><tr><th>位号</th><th>物料</th><th>字段</th><th>原值</th><th>新值</th></tr></thead>
                    <tbody>
                    @foreach ($diff['changed'] as $change)
                        <tr class="is-mod">
                            <td class="ebom-mono">{{ implode(',', (array) ($change['designators'] ?? [])) }}</td>
                            <td>{{ $names[(int) ($change['item']['material_id'] ?? 0)] ?? ('#'.($change['item']['material_id'] ?? '')) }}</td>
                            <td>{{ $fields[$change['field']] ?? $change['field'] }}</td>
                            <td>{{ is_array($change['from']) ? implode(',', $change['from']) : ($change['from'] ?? '—') }}</td>
                            <td>{{ is_array($change['to']) ? implode(',', $change['to']) : ($change['to'] ?? '—') }}</td>
                        </tr>
                    @endforeach
                    @foreach ($diff['cost_changed'] as $change)
                        <tr class="is-cost">
                            <td class="ebom-mono">{{ implode(',', (array) ($change['designators'] ?? [])) }}</td>
                            <td>{{ $names[(int) ($change['item']['material_id'] ?? 0)] ?? ('#'.($change['item']['material_id'] ?? '')) }}</td>
                            <td>单价（分）</td>
                            <td class="ebom-mono">{{ number_format(((int) ($change['from'] ?? 0)) / 100, 4) }}</td>
                            <td class="ebom-mono">{{ number_format(((int) ($change['to'] ?? 0)) / 100, 4) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </section>
        @endif
    @endif
</div>