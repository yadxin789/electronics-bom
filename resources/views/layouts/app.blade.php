<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', '电子产品 BOM 管理')</title>
    @if (file_exists(public_path('vendor/electronics-bom/css/ebom.css')))
        <link rel="stylesheet" href="{{ asset('vendor/electronics-bom/css/ebom.css') }}">
    @endif
    @livewireStyles
    @stack('styles')
</head>
<body class="ebom-app">
    <nav class="ebom-nav">
        <a href="{{ route('ebom.projects.index') }}">BOM 工程</a>
        <a href="{{ route('ebom.health') }}">健康检查</a>
        <a href="{{ route('ebom.compare') }}">版本对比</a>
        <a href="{{ route('ebom.where-used') }}">反查</a>
        @if (config('electronics-bom.features.excel_export'))
            <a href="{{ route('ebom.export') }}">导出</a>
        @endif
        @if (config('electronics-bom.features.material_library'))
            <a href="{{ route('ebom.import') }}">导入</a>
        @endif
    </nav>
    <main class="ebom-main">
        @yield('content')
        {{ $slot ?? '' }}
    </main>
    @livewireScripts
    @stack('scripts')
</body>
</html>
