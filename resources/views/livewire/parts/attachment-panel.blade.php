<div class="ebom-panel">
    <h3>规格书与附件</h3>
    @if (session('ebom.message')) <div class="ebom-ok">{{ session('ebom.message') }}</div> @endif
    <select wire:model="category">
        <option value="spec">规格书</option>
        <option value="drawing">图纸</option>
        <option value="cert">认证</option>
        <option value="test_report">测试报告</option>
    </select>
    <input type="file" wire:model="file" />
    <button wire:click="upload">上传</button>

    <ul>
        @foreach ($attachments as $attachment)
            <li>{{ $attachment->original_name }}（{{ $attachment->category }}）</li>
        @endforeach
    </ul>
</div>
