<x-app-layout :wide="true">
    <x-slot name="header"><h1 class="font-semibold text-slate-900">個人資料</h1></x-slot>
    <div class="page-shell"><div class="mx-auto max-w-5xl space-y-5 px-4 py-5 sm:px-6">
        @if(session('status') === 'profile-updated')<p role="status" class="rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">個人資料已更新。</p>@endif
        <section class="ui-card flex items-center gap-4"><img src="{{ $user->avatar_url }}" alt="會員頭像" class="h-20 w-20 rounded-full object-cover"><div class="min-w-0"><h2 class="text-xl font-semibold">{{ $user->name }}</h2><p class="mt-1 break-all text-sm text-slate-500">{{ $user->email }}</p><p class="mt-2 text-xs text-emerald-700">{{ \App\Support\PersonalProfile::complete($user) ? '資料已完成' : '尚未完成資料' }}</p></div></section>
        @include('profile.partials.personal-summary')
        <section class="ui-card"><h2 class="font-semibold">登山補充資料</h2><p class="mt-3 text-sm text-slate-600">登山年資：{{ $user->hiking_experience ?: '未填寫' }} · 血型：{{ $user->blood_type ?: '未填寫' }}</p><p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $user->bio }}</p></section>
    </div></div>
</x-app-layout>
