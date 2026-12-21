<div class="ebom-card">
    <h1>BOM 导入</h1>

    <select wire:model.live="projectId">
        <option value="">选择工程</option>
        @foreach ($projects as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </select>

    <div class="ebom-editor-tabs" style="margin:12px 0;">
        <button type="button" class="ebom-tab {{ $mode === 'standard' ? 'is-active' : '' }}" wire:click="$set('mode', 'standard')">标准模板 / JSON</button>
        <button type="button" class="ebom-tab {{ $mode === 'eda' ? 'is-active' : '' }}" wire:click="$set('mode', 'eda')">软件 BOM（PCB / 结构设计）</button>
    </div>

    @if ($mode === 'eda')
        <p class="ebom-muted">
            支持各家 PCB 设计软件与结构设计软件导出的 BOM（.xlsx / .csv，≤ 5 MB）。表头会自动识别来源并逐列对位，
            认不出的列会原样保留在该行扩展字段里，不会丢。<br />
            @if (($family ?? 'eda') === 'cad')
                塑胶料 / 五金料走结构设计软件档案：SolidWorks、PTC Creo、Siemens NX、Inventor、CATIA、AutoCAD、FreeCAD——
                零件号、名称、描述、图号、版本、材料、颜色、表面处理、料厚、模具号、穴数、单重、尺寸、公差、工艺、数量等。
            @else
                电子料走 PCB 设计软件档案：Altium Designer、KiCad、OrCAD / Allegro、PADS、立创EDA、Xpedition——
                位号、名称/值、封装、规格、数量、制造商、MPN、供应商、供应商料号、数据手册、库参考、原理图页、贴装方式、装配面等。
            @endif
        </p>

        <div class="ebom-inline">
            <label class="ebom-field">
                <span>文件</span>
                <input type="file" wire:model="file" accept=".xlsx,.csv" />
            </label>
            <label class="ebom-field">
                <span>来源工具</span>
                <select wire:model.live="tool">
                    @foreach ($tools as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="ebom-field">
                <span>导入到</span>
                <select wire:model.live="targetCategory">
                    @foreach ($categories as $key => $definition)
                        <option value="{{ $key }}">{{ $definition['label'] }}</option>
                    @endforeach
                </select>
            </label>
            <button type="button" class="ebom-btn" wire:click="previewFile" wire:loading.attr="disabled">预览列映射</button>
            <button type="button" class="ebom-btn ebom-btn-primary" wire:click="import" @disabled(! $projectId) wire:loading.attr="disabled">开始导入</button>
        </div>

        @if (! empty($preview['error']))
            <div class="ebom-alert ebom-alert-danger">{{ $preview['error'] }}</div>
        @elseif (! empty($preview['headers']))
            <div class="ebom-alert {{ ! empty($preview['usable']) ? 'ebom-alert-ok' : 'ebom-alert-danger' }}">
                识别为 <strong>{{ $preview['label'] }}</strong>
                @if (! empty($preview['score']))（匹配分 {{ $preview['score'] }}）@endif
                · 已对上 {{ count($preview['mapping']) }} 列
                @if (! empty($preview['missing'])) · 未出现 {{ count($preview['missing']) }} 个统一字段（允许为空）@endif
                @if (empty($preview['usable']))
                    · 没认出{{ ($family ?? 'eda') === 'cad' ? '零件号/名称/材料/规格' : '位号/名称/封装' }}，请手动指定来源工具
                @endif
            </div>

            <div class="ebom-bom-wrap">
                <table class="ebom-table ebom-table-compact">
                    <thead><tr><th>统一字段</th><th>文件里的列</th></tr></thead>
                    <tbody>
                    @foreach ($preview['mapping'] as $key => $header)
                        <tr><td class="ebom-mono">{{ $key }}</td><td>{{ $header }}</td></tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

            @if (! empty($preview['unmapped']))
                <p class="ebom-muted">未映射列（会存进扩展字段）：{{ implode('、', $preview['unmapped']) }}</p>
            @endif

            @if (! empty($preview['sample']))
                <details>
                    <summary class="ebom-link">看前 {{ count($preview['sample']) }} 行</summary>
                    <div class="ebom-bom-wrap">
                        <table class="ebom-table ebom-table-compact">
                            <thead>
                            <tr>@foreach ($preview['headers'] as $header)<th>{{ $header }}</th>@endforeach</tr>
                            </thead>
                            <tbody>
                            @foreach ($preview['sample'] as $row)
                                <tr>@foreach ($preview['headers'] as $header)<td>{{ $row[$header] ?? '' }}</td>@endforeach</tr>
                            @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif
        @endif
    @else
        <div class="ebom-toolbar">
            <input type="file" wire:model="file" accept=".xlsx,.csv" />
            <small>支持 .xlsx / .csv（≤ 5 MB，≤ 5000 行）：首行表头为 位号、料号、名称、封装、数量、品类（或 designators/part_number/name/package/quantity/category_key）</small>
        </div>

        <p>或粘贴 JSON 行数组：</p>
        <textarea wire:model="content" rows="10" placeholder='[{"part_number":"R1","name":"电阻","quantity":2,"designators":"R1,R2"}]'></textarea>

        <button wire:click="import" @disabled(! $projectId)>导入</button>
    @endif

    @if ($result)
        <p>
            成功导入 {{ $result['imported'] ?? 0 }} 行，失败 {{ count($result['errors'] ?? []) }} 行
            @if (isset($result['created'])) · 新建物料 {{ $result['created'] }} 个 · 覆盖已有行 {{ $result['updated'] }} 行 @endif
            @if (! empty($result['tool_label'])) · 来源：{{ $result['tool_label'] }} @endif
        </p>
        @foreach (($result['errors'] ?? []) as $error)
            <div class="ebom-error">{{ $error }}</div>
        @endforeach
    @endif
</div>
