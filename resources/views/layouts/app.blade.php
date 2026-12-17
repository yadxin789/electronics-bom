<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? '电子产品 BOM 管理' }}</title>
    @if (file_exists(public_path('vendor/electronics-bom/css/ebom.css')))
        <link rel="stylesheet" href="{{ asset('vendor/electronics-bom/css/ebom.css') }}">
    @endif
    @livewireStyles
    @stack('styles')
</head>
<body class="ebom-app">
<div class="ebom-shell">
    <aside class="ebom-sidebar">
        <a class="ebom-brand" href="{{ route('ebom.workbench') }}">
            <span class="ebom-brand-mark">B</span>
            <span class="ebom-brand-text">电子产品 BOM<small>Engineering BOM</small></span>
        </a>

        <nav class="ebom-menu">
            <div class="ebom-menu-group">总览</div>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.workbench') ? 'is-active' : '' }}" href="{{ route('ebom.workbench') }}">工作台</a>

            <div class="ebom-menu-group">物料管理</div>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.materials.*') ? 'is-active' : '' }}" href="{{ route('ebom.materials.index') }}">物料列表</a>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.categories.*') ? 'is-active' : '' }}" href="{{ route('ebom.categories.index') }}">物料分类</a>

            <div class="ebom-menu-group">BOM 管理</div>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.projects.*') ? 'is-active' : '' }}" href="{{ route('ebom.projects.index') }}">BOM 工程</a>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.compare') ? 'is-active' : '' }}" href="{{ route('ebom.compare') }}">版本对比</a>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.where-used') ? 'is-active' : '' }}" href="{{ route('ebom.where-used') }}">反查</a>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.health') ? 'is-active' : '' }}" href="{{ route('ebom.health') }}">健康检查</a>

            <div class="ebom-menu-group">文档</div>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.documents.*') ? 'is-active' : '' }}" href="{{ route('ebom.documents.index') }}">文件中心</a>

            <div class="ebom-menu-group">数据与设置</div>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.settings.coding') ? 'is-active' : '' }}" href="{{ route('ebom.settings.coding') }}">编码规则</a>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.settings.index') ? 'is-active' : '' }}" href="{{ route('ebom.settings.index') }}">系统设置</a>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.labels') ? 'is-active' : '' }}" href="{{ route('ebom.labels') }}">标签打印</a>
            <a class="ebom-menu-item {{ request()->routeIs('ebom.exports') ? 'is-active' : '' }}" href="{{ route('ebom.exports') }}">导出中心</a>
            @if (config('electronics-bom.features.material_library'))
                <a class="ebom-menu-item {{ request()->routeIs('ebom.import') ? 'is-active' : '' }}" href="{{ route('ebom.import') }}">导入</a>
            @endif
            @if (config('electronics-bom.features.excel_export'))
                <a class="ebom-menu-item {{ request()->routeIs('ebom.export') ? 'is-active' : '' }}" href="{{ route('ebom.export') }}">导出</a>
            @endif
            <a class="ebom-menu-item {{ request()->routeIs('ebom.ecn.*') ? 'is-active' : '' }}" href="{{ route('ebom.ecn.index') }}">变更管理</a>
        </nav>
    </aside>

    <div class="ebom-body">
        <header class="ebom-topbar">
            <form class="ebom-global-search" method="get" action="{{ route('ebom.search') }}">
                <span class="ebom-global-search-icon">⌕</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="搜料号 / 名称 / 品牌 / MPN / 条码…（Enter 搜索）" autocomplete="off">
            </form>
            <div class="ebom-topbar-right">
                <a class="ebom-btn ebom-btn-primary" href="{{ route('ebom.materials.create') }}">＋ 新建物料</a>
                @if (auth()->check())
                    <span class="ebom-user">{{ auth()->user()->name ?? auth()->user()->email }}</span>
                @endif
            </div>
        </header>

        <main class="ebom-main">
            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>
</div>
@livewire('ebom-command-palette')
@livewireScripts
@stack('scripts')
</body>
</html>