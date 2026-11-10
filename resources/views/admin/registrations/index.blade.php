<x-admin-layout>
    <section class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">REGISTRATION CENTER</p><h1 class="mt-2 text-3xl font-semibold text-slate-950">每一趟出發，都準備好了。</h1><p class="mt-3 text-sm text-slate-500">集中查看報名進度、收齊團員資料，產生行前名單。</p></div>
        <span class="ui-chip">共 {{ $activities->total() }} 個{{ $type === 'wish' ? '許願揪團' : '活動' }}</span>
    </section>
    <section class="ui-card space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <nav aria-label="行程類型" class="flex gap-2 rounded-full bg-slate-100 p-1">
                @foreach(['wish' => '許願揪團', 'trip' => '活動報名'] as $key => $label)
                    <a href="{{ route('admin.trips.index', ['type' => $key]) }}" class="rounded-full px-5 py-2 text-sm font-semibold {{ $type === $key ? 'bg-white text-emerald-700 shadow-sm' : 'text-slate-500' }}" @if($type === $key) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>
            <form method="GET" class="flex w-full gap-2 sm:w-auto">
                <input type="hidden" name="type" value="{{ $type }}"><label for="activity-search" class="sr-only">搜尋行程名稱</label>
                <input id="activity-search" type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="搜尋行程名稱" class="min-w-0 flex-1 rounded-2xl border-slate-200 text-sm"><button class="ui-btn-dark">搜尋</button>
                @if(!empty($filters['q']))<a href="{{ route('admin.trips.index', ['type' => $type]) }}" class="ui-btn-ghost">清除</a>@endif
            </form>
        </div>
        <p class="text-xs leading-5 text-slate-500">每個行程已自動建立團員資料表。進入管理頁即可複製表單連結、檢查資料與匯出名單。</p>
    </section>
    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" aria-label="行程報名進度">
        @forelse($activities as $activity)
            @php
                $title = $type === 'wish' ? $activity->mountain : $activity->title;
                $date = $type === 'wish' ? $activity->wished_date : $activity->departure_time;
                $quota = $type === 'wish' ? $activity->expected_participants : $activity->quota;
                $percent = $quota > 0 ? min(100, round($activity->joined_count / $quota * 100)) : null;
            @endphp
            <article class="ui-card flex flex-col">
                <div class="flex items-center justify-between gap-3 text-xs"><span class="font-semibold text-emerald-700">{{ $date?->format('Y/m/d') ?? '日期待定' }}</span><span class="rounded-full bg-slate-100 px-3 py-1 text-slate-500">{{ $type === 'wish' ? ($activity->homepage_group === 'guided' ? '嚮導團' : '自組團') : (['open' => '報名中', 'full' => '已滿', 'closed' => '已截止', 'completed' => '已完成'][$activity->status] ?? $activity->status) }}</span></div>
                <h2 class="mt-4 text-xl font-semibold text-slate-950">{{ $title }}</h2>
                <p class="mt-2 text-sm text-slate-500">發起人 · {{ $activity->user?->name ?? '已刪除會員' }}</p>
                <div class="mt-6 flex items-end justify-between"><p><strong class="text-3xl font-semibold text-slate-950">{{ $activity->joined_count }}</strong><span class="ml-1 text-sm text-slate-500">{{ $quota > 0 ? '/ '.$quota.' 人' : '人已加入' }}</span></p><span class="text-xs text-slate-500">{{ $quota > 0 ? ($type === 'wish' ? '目標人數' : '報名名額') : '未設定人數目標' }}</span></div>
                @if($percent !== null)<div role="progressbar" aria-label="已加入人數比例" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}" class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div></div>@endif
                <div class="mt-5 grid grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm"><div><span class="block text-xs text-slate-500">已交資料表</span><strong class="mt-1 block">{{ $activity->registrations_count }} 份</strong></div><div><span class="block text-xs text-slate-500">待付款訂單</span><strong class="mt-1 block">{{ $activity->pending_count ?? 0 }} 筆</strong></div></div>
                <a href="{{ route('admin.registrations.show', [$type, $activity->id]) }}" class="ui-btn-primary mt-6 w-full">查看進度與團員 →</a>
            </article>
        @empty
            <div class="ui-empty md:col-span-2 xl:col-span-3"><p class="font-semibold">目前沒有符合條件的行程</p><p class="mt-2 text-sm text-slate-500">新增行程後，報名管理與團員資料表會自動出現在這裡。</p></div>
        @endforelse
    </section>
    {{ $activities->links() }}
</x-admin-layout>
