<div class="ebom-card">
    <h1>BOM 工程</h1>

    <div class="ebom-toolbar">
        <input wire:model="name" placeholder="项目名称" />
        <input wire:model="version" placeholder="版本号" />
        <button wire:click="create">新建工程</button>
    </div>

    @error('name') <div class="ebom-error">{{ $message }}</div> @enderror

    <table class="ebom-table">
        <thead>
        <tr><th>项目</th><th>版本</th><th>状态</th><th>验证</th><th>操作</th></tr>
        </thead>
        <tbody>
        @forelse ($projects as $project)
            <tr>
                <td>{{ $project->name }}</td>
                <td>{{ $project->version }}</td>
                <td>{{ $project->status }}</td>
                <td>{{ $project->validated ? '已验证' : '未验证' }}</td>
                <td><a href="{{ route('ebom.projects.edit', ['project' => $project->id]) }}">编辑</a></td>
            </tr>
        @empty
            <tr><td colspan="5">暂无工程</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
