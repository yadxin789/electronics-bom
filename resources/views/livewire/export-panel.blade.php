<div class="ebom-card">
    <h1>BOM 导出</h1>
    <select wire:model.live="projectId">
        <option value="">选择工程</option>
        @foreach ($projects as $id => $name)
            <option value="{{ $id }}">{{ $name }}</option>
        @endforeach
    </select>
    <select wire:model="type">
        <option value="quote">询价 BOM</option>
        <option value="smt">SMT 贴片清单</option>
        <option value="flat">层级展开</option>
        <option value="cost">成本明细</option>
    </select>
    <button wire:click="download" @disabled(! $projectId)>下载 CSV</button>
    <button wire:click="downloadExcel" @disabled(! $projectId)>下载 Excel</button>
    <button wire:click="downloadPdf" @disabled(! $projectId)>下载 PDF</button>
    <button wire:click="downloadZip" @disabled(! $projectId)>下载 ZIP 归档</button>

    <hr>

    <h2>标准六类 BOM</h2>
    <p>一个 xlsx 六个 sheet（电子料 / 塑胶料 / 五金料 / 部件料 / 辅料 / 包装料），每张表用它自己的表头。</p>
    <select wire:model="sixStyle">
        <option value="union">电子料用并集表头（本系统通用）</option>
        <option value="altium">电子料用 Altium 列名（回灌给硬件）</option>
    </select>
    <button wire:click="downloadSixSheets" @disabled(! $projectId)>下载六表 Excel</button>
</div>
