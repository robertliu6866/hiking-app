<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3">
            <h2 class="text-base font-semibold text-slate-900">經驗資格審核</h2>
            <a href="{{ route('admin.dashboard') }}" class="text-sm font-medium text-emerald-700">管理首頁</a>
        </div>
    </x-slot>

    <div class="page-shell"><div class="page-container space-y-4">
        @if (session('success'))
            <div class="rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif

        @forelse ($applications as $application)
            <section class="ui-card space-y-4">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-sm font-semibold text-slate-950">{{ $application->user->name }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $application->created_at->format('Y/m/d H:i') }} · {{ $application->requested_level === 'trial_organizer' ? '申請 Lv.2 試用揪團者' : '申請 Lv.1 參與者' }}</p>
                    </div>
                    <span class="rounded-full px-2.5 py-1 text-xs font-semibold {{ $application->status === 'pending' ? 'bg-amber-50 text-amber-700' : ($application->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') }}">{{ $application->status === 'pending' ? '待審核' : ($application->status === 'approved' ? '已核准' : '未核准') }}</span>
                </div>
                <dl class="grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-slate-500">登山年資</dt><dd class="mt-1 font-medium text-slate-900">{{ $application->hiking_years }}</dd></div>
                    <div><dt class="text-slate-500">活動次數</dt><dd class="mt-1 font-medium text-slate-900">{{ $application->activity_count ?? '-' }}</dd></div>
                    <div><dt class="text-slate-500">最長距離</dt><dd class="mt-1 font-medium text-slate-900">{{ $application->longest_distance_km ? $application->longest_distance_km.' km' : '-' }}</dd></div>
                    <div><dt class="text-slate-500">最高爬升</dt><dd class="mt-1 font-medium text-slate-900">{{ $application->highest_elevation_gain_m ? $application->highest_elevation_gain_m.' m' : '-' }}</dd></div>
                </dl>
                <p class="whitespace-pre-line text-sm leading-6 text-slate-700">{{ $application->experience_summary }}</p>
                @if ($application->evidence_url)
                    <a class="text-sm font-medium text-emerald-700 underline" href="{{ $application->evidence_url }}" target="_blank" rel="noopener">查看佐證連結</a>
                @endif
                @if ($application->status === 'pending')
                    <div class="grid gap-3 sm:grid-cols-2">
                        <form method="POST" action="{{ route('admin.experience-applications.approve', $application) }}" class="space-y-2">@csrf @method('PATCH')
                            <textarea name="review_note" rows="2" class="w-full" placeholder="核准備註（選填）"></textarea>
                            <button class="ui-btn-primary w-full">核准</button>
                        </form>
                        <form method="POST" action="{{ route('admin.experience-applications.reject', $application) }}" class="space-y-2">@csrf @method('PATCH')
                            <textarea name="review_note" rows="2" required class="w-full" placeholder="請說明未核准原因"></textarea>
                            <button class="ui-btn-ghost w-full">未核准</button>
                        </form>
                    </div>
                @elseif ($application->review_note)
                    <p class="rounded-xl bg-slate-50 px-3 py-2 text-sm text-slate-600">審核備註：{{ $application->review_note }}</p>
                @endif
            </section>
        @empty
            <section class="ui-card text-sm text-slate-500">目前沒有資格申請。</section>
        @endforelse
    </div></div>
</x-app-layout>
