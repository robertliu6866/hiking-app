<x-admin-layout>
    <div class="print:hidden"><a href="{{ route('admin.trips.index', ['type' => $type]) }}" class="text-sm font-medium text-emerald-700">← 返回報名管理</a></div>
    <section class="flex flex-wrap items-start justify-between gap-5">
        <div><p class="text-xs font-semibold tracking-widest text-emerald-700">{{ $type === 'wish' ? '許願揪團' : '活動報名' }} · 團務總覽</p><h1 class="mt-2 text-3xl font-semibold text-slate-950">{{ $title }}</h1><p class="mt-3 text-sm text-slate-500">{{ ($type === 'wish' ? $activity->wished_date : $activity->departure_time)?->format('Y/m/d H:i') ?? '日期待定' }} · 發起人 {{ $activity->user?->name ?? '已刪除會員' }}</p></div>
        <div class="flex flex-wrap gap-2 print:hidden"><a href="{{ route('admin.registrations.export', [$type, $activity->id]) }}" class="ui-btn-dark">匯出完整 CSV</a><button type="button" x-data x-on:click="document.querySelectorAll('details[data-member]').forEach(el => el.open = true); window.print()" class="ui-btn-ghost">列印目前名單</button></div>
    </section>
    <section class="grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="報名統計">
        @foreach(['joined' => '已加入團員', 'pending' => '等待付款', 'complete' => '資料已齊全', 'missing' => '待補齊資料'] as $key => $label)
            <div class="ui-panel"><p class="text-xs text-slate-500">{{ $label }}</p><p class="mt-2 text-3xl font-semibold {{ $key === 'missing' && $stats[$key] ? 'text-amber-600' : 'text-slate-950' }}">{{ $stats[$key] }}<span class="ml-1 text-xs font-normal text-slate-400">人</span></p></div>
        @endforeach
    </section>
    <section class="rounded-3xl border border-emerald-200 bg-emerald-50 p-5 print:hidden">
        <div class="flex flex-wrap items-start justify-between gap-4"><div><h2 class="font-semibold text-emerald-950">團員資料表，已自動準備好</h2><p class="mt-2 text-sm leading-6 text-emerald-800">分享給已加入的團員，系統會帶入他們的會員資料，再補充行前需求。此表單不會變更報名或付款狀態。</p></div><a href="{{ route('registrations.show', [$type, $activity->id]) }}" class="ui-btn-ghost">預覽表單 ↗</a></div>
        <div class="mt-4 flex flex-wrap gap-2" x-data="{ copied: false, failed: false }"><label for="form-link" class="sr-only">團員資料表連結</label><input id="form-link" type="text" readonly value="{{ route('registrations.show', [$type, $activity->id]) }}" class="min-w-0 flex-1 bg-white" x-ref="link"><button type="button" class="ui-btn-primary" x-on:click="try { await navigator.clipboard.writeText($refs.link.value); copied = true; failed = false; } catch (error) { $refs.link.select(); failed = true; }" x-text="copied ? '已複製' : '複製連結'">複製連結</button><span role="status" class="w-full text-xs text-emerald-800" x-show="copied || failed" x-cloak x-text="copied ? '表單連結已複製，可分享給團員。' : '請選取上方連結手動複製。'"></span></div>
    </section>
    <section class="ui-card space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3"><div><h2 class="text-xl font-semibold text-slate-950">團員名單與個人資料</h2><p class="mt-2 text-xs text-slate-500">資料齊全＝已交表單，且隊員必填個人資料皆已填妥。統計僅計入已加入及待付款團員。</p></div><span class="ui-chip">目前顯示 {{ $rows->count() }} 人</span></div>
        <form method="GET" class="grid gap-3 rounded-2xl bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-4 print:hidden">
            <div><label for="member-search" class="ui-label">搜尋團員</label><input id="member-search" type="search" name="q" maxlength="100" value="{{ $filters['q'] ?? '' }}" placeholder="姓名、Email、電話" class="w-full rounded-2xl border-slate-200 text-sm"></div>
            <div><label for="status-filter" class="ui-label">報名狀態</label><select id="status-filter" name="status" class="w-full"><option value="">全部狀態</option>@foreach($labels as $key => $label)<option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>@endforeach</select></div>
            <div><label for="completion-filter" class="ui-label">資料進度</label><select id="completion-filter" name="completion" class="w-full"><option value="">全部資料</option><option value="complete" @selected(($filters['completion'] ?? '') === 'complete')>資料齊全</option><option value="missing" @selected(($filters['completion'] ?? '') === 'missing')>待補資料</option></select></div>
            <div class="flex items-end gap-2"><button class="ui-btn-dark flex-1">套用篩選</button><a href="{{ route('admin.registrations.show', [$type, $activity->id]) }}" class="ui-btn-ghost">重設</a></div>
        </form>
        <div class="divide-y divide-slate-100">
            @forelse($rows as $row)
                @php($member = $row['user'])
                @php($form = $row['registration'])
                <details data-member class="group py-5 first:pt-0 print:break-inside-avoid">
                    <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-4 rounded-xl focus-visible:outline focus-visible:outline-emerald-600">
                        <div class="flex min-w-0 items-center gap-3"><span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 font-semibold text-emerald-700">{{ mb_substr($member->name, 0, 1) }}</span><div><h3 class="font-semibold text-slate-900">{{ $member->name }}</h3><p class="mt-1 break-all text-xs text-slate-500">{{ $member->email }}</p></div></div>
                        <div class="flex flex-wrap items-center gap-2 text-xs"><span class="rounded-full bg-slate-100 px-3 py-1 font-medium text-slate-700">{{ $row['status_label'] }}</span><span class="rounded-full px-3 py-1 font-medium {{ $row['complete'] ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">{{ $row['complete'] ? '資料齊全' : '待補資料' }}</span><span class="ml-2 text-slate-400 print:hidden">展開明細 ＋</span></div>
                    </summary>
                    <div class="mt-5 grid gap-5 rounded-2xl bg-slate-50 p-5 lg:grid-cols-2">
                        <div><h4 class="text-xs font-semibold tracking-wider text-emerald-700">個人與聯絡資料</h4><dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
                            @foreach(['電話' => $member->telephone, '手機' => $member->phone, '生日' => $member->birth_date?->format('Y-m-d'), '國籍' => $member->nationality, '證件號碼' => $member->masked_identity_number, '地址' => $member->address, '年齡' => $member->birth_date?->age ?? $member->age, '性別' => $member->gender, '登山經驗' => $member->hiking_experience, '緊急聯絡人' => $member->emergency_contact_name, '緊急聯絡電話' => $member->emergency_contact_phone] as $label => $value)<div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 break-words text-slate-900">{{ filled($value) ? $value : '未填寫' }}</dd></div>@endforeach
                        </dl></div>
                        <div><h4 class="text-xs font-semibold tracking-wider text-emerald-700">本次行程需求</h4><dl class="mt-4 grid grid-cols-2 gap-4 text-sm">
                            @foreach(['飲食需求' => $form?->dietary_restrictions, '健康備註' => $form?->health_notes, '特殊需求' => $form?->special_requests, '其他備註' => $form?->notes] as $label => $value)<div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 whitespace-pre-line break-words text-slate-900">{{ filled($value) ? $value : ($form ? '無特別需求' : '尚未交表') }}</dd></div>@endforeach
                        </dl></div>
                        <div class="border-t border-slate-200 pt-3 text-xs text-slate-500 lg:col-span-2">
                            @if($row['missing'])<p class="text-amber-700">待補：{{ implode('、', $row['missing']) }}</p>@endif
                            <p class="mt-1">表單更新：{{ $form?->updated_at?->format('Y/m/d H:i') ?? '尚未提交' }}
                                @if($row['order']) · 訂單 {{ $row['order']->merchant_order_id }} · NT$ {{ number_format($row['order']->amount) }} · {{ $row['order']->isPaid() ? '已付款' : '尚未付款' }} @else · 無付款訂單 @endif
                            </p>
                        </div>
                    </div>
                </details>
            @empty
                <p class="py-10 text-center text-sm text-slate-500">目前沒有符合條件的團員。</p>
            @endforelse
        </div>
    </section>
    <p class="text-xs leading-5 text-slate-400">本表含團員聯絡與健康資料，僅供管理員進行團務聯繫。列印日期：{{ now()->format('Y/m/d H:i') }}。CSV 匯出包含完整名單，不受目前篩選影響。</p>
</x-admin-layout>
