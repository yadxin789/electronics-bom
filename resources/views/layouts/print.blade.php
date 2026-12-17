<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? '打印' }}</title>
    @if (file_exists(public_path('vendor/electronics-bom/css/ebom.css')))
        <link rel="stylesheet" href="{{ asset('vendor/electronics-bom/css/ebom.css') }}">
    @endif
    @livewireStyles
    @stack('styles')
</head>
<body class="ebom-app ebom-print-app">
<div class="ebom-shell ebom-shell-plain">
    <main class="ebom-main ebom-main-plain">
        {{ $slot ?? '' }}
        @yield('content')
    </main>
</div>
@livewireScripts
@stack('scripts')
</body>
</html>