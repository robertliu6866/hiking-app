<!DOCTYPE html>
<html lang="zh-Hant">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>報名管理 · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/livewire.js'])
    @livewireStyles
</head>
<body class="bg-slate-50">
    <header class="border-b border-slate-200 bg-white print:hidden">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-4 px-4 py-4 sm:px-8">
            <a href="{{ route('admin.trips.index') }}" class="flex items-center gap-3 font-semibold text-slate-900"><x-application-logo class="h-10 w-10" /><span>劉里長登山社<span class="block text-xs font-normal text-slate-500">團務管理中心</span></span></a>
            <nav aria-label="後台導覽" class="flex flex-wrap items-center gap-2 text-sm">
                <a href="{{ route('admin.trips.index') }}" class="ui-btn-soft" @if(request()->routeIs('admin.trips.*', 'admin.registrations.*')) aria-current="page" @endif>報名管理</a>
                <a href="{{ route('admin.dashboard') }}" class="px-3 py-2 text-slate-600">管理首頁</a>
                <a href="{{ route('lotteries.yushan') }}" class="px-3 py-2 text-emerald-700">回到前台 ↗</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-8 print:max-w-none print:p-0">
        @if(session('success'))<p role="status" class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</p>@endif
        {{ $slot }}
    </main>
    @livewireScriptConfig
</body>
</html>
