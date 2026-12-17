<div class="ebom-page">
    <div class="ebom-page-head">
        <div>
            <h1>物料分类</h1>
            <p class="ebom-muted">六级大类 → 中类 → 小类，共 {{ $flat->count() }} 个分类节点，已归类物料 {{ number_format($materialTotal) }} 个。中类是料号流水段的归属单位。</p>
        </div>
    </div>

    @if ($message)
        <div class="ebom-alert ebom-alert-ok">{{ $message }}</div>
    @endif
    @error('form')
        <div class="ebom-alert ebom-alert-danger">{{ $message }}</div>
    @enderror

    <div class="ebom-split-rev">
        <section class="ebom-card ebom-table-card">
            <table class="ebom-table">
                <thead><tr><th>分类</th><th>编码</th><th>层级</th><th>物料数</th><th></th></tr></thead>
                <tbody>
                @foreach ($flat as $category)
                    <tr>
                        <td>
                            <span class="ebom-tree-indent" style="padding-left: {{ ($category->level - 1) * 18 }}px">
                                {{ $category->name }}
                            </span>
                        </td>
                        <td class="ebom-mono">{{ $category->path }}</td>
                        <td>L{{ $category->level }}</td>
                        <td>{{ number_format($counts[$category->id] ?? 0) }}</td>
                        <td class="ebom-actions-cell">
                            <button type="button" class="ebom-link" wire:click="edit({{ $category->id }})">编辑</button>
                            <button type="button" class="ebom-link ebom-link-danger" wire:click="delete({{ $category->id }})" wire:confirm="删除该分类？存在子分类或物料时会被拒绝。">删除</button>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>

        <aside class="ebom-card">
            <h2 class="ebom-card-title">{{ $editingId ? '编辑分类' : '新增分类' }}</h2>
            <div class="ebom-form-stack">
                <label class="ebom-field">
                    <span>分类编码 <em>*</em></span>
                    <input type="text" wire:model="code" placeholder="如 01 / 0101 / EL">
                    @error('code') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>

                <label class="ebom-field">
                    <span>分类名称 <em>*</em></span>
                    <input type="text" wire:model="name" placeholder="如 电阻">
                    @error('name') <small class="ebom-field-error">{{ $message }}</small> @enderror
                </label>

                <label class="ebom-field">
                    <span>上级分类</span>
                    <select wire:model="parentId">
                        <option value="">（作为大类）</option>
                        @foreach ($flat as $option)
                            <option value="{{ $option->id }}">{{ str_repeat('　', $option->level - 1) }}{{ $option->name }}</option>
                        @endforeach
                    </select>
                </label>

                <label class="ebom-field">
                    <span>排序</span>
                    <input type="number" wire:model="sortOrder">
                </label>

                <div class="ebom-form-actions">
                    @if ($editingId)
                        <button type="button" class="ebom-btn" wire:click="resetForm">取消编辑</button>
                    @endif
                    <button type="button" class="ebom-btn ebom-btn-primary" wire:click="save">保存</button>
                </div>
            </div>
        </aside>
    </div>
</div>