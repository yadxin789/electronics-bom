<div class="ebom-panel">
    <h3>物料品类</h3>
    <ul>
        @foreach ($categories as $key => $name)
            <li><button wire:click="$set('categoryKey', '{{ $key }}')">{{ $name }}</button></li>
        @endforeach
    </ul>
    <p>当前：{{ $categoryKey ?: '未选择' }}</p>
</div>
