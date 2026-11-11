<x-app-layout>
    <x-slot name="header"><h1 class="text-base font-semibold text-slate-900">團員報名資料表</h1></x-slot>
    <div class="page-shell"><div class="page-container space-y-4">
        <section class="ui-card"><p class="text-xs font-semibold text-emerald-700">行前準備 · 團員資料</p><h2 class="mt-2 text-2xl font-semibold text-slate-950">{{ $title }}</h2><p class="mt-2 text-sm leading-6 text-slate-500">{{ ($type === 'wish' ? $activity->wished_date : $activity->departure_time)?->format('Y/m/d') ?? '日期待定' }}<br>填妥聯絡資訊與行前需求，讓團隊更好準備。此表單只補齊資料，不變更報名或付款狀態。</p></section>
        @if(session('success'))<p role="status" class="rounded-2xl bg-emerald-50 p-4 text-sm text-emerald-800">{{ session('success') }}</p>@endif
        @if(!$canFill)<p class="rounded-2xl bg-amber-50 p-4 text-sm text-amber-800">管理員預覽模式。已加入行程或持有有效待付款訂單的團員，登入後即可填寫自己的資料。</p>@endif
        @if($errors->any())<div role="alert" class="rounded-2xl bg-red-50 p-4 text-sm text-red-700"><p class="font-semibold">請確認以下欄位</p><ul class="mt-2 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        @if(!\App\Support\PersonalProfile::complete($user))<div class="rounded-2xl bg-blue-50 p-4 text-sm leading-6 text-blue-800">你的隊員個人資料尚未填妥，請先<a href="{{ route('profile.edit') }}" class="font-semibold underline">補齊個人資料</a>。此頁可更新本次行程需求。</div>@endif
        <form method="POST" action="{{ route('registrations.store', [$type, $activity->id]) }}" class="space-y-4">
            @csrf
            <fieldset @disabled(!$canFill) class="ui-card space-y-4">
                <legend class="sr-only">個人聯絡資訊</legend><h3 class="font-semibold text-slate-950">01 · 個人聯絡資訊</h3>
                <p class="text-sm text-slate-600">{{ $user->name }}<span class="mt-1 block break-all text-xs text-slate-400">{{ $user->email }}</span></p>
                @foreach(['phone' => '手機', 'emergency_contact_name' => '緊急聯絡人', 'emergency_contact_phone' => '緊急聯絡電話'] as $field => $label)
                    <div><label for="{{ $field }}" class="ui-label">{{ $label }} <span class="text-red-600">*</span></label><input id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'emergency_contact_name' ? 'text' : 'tel' }}" required maxlength="{{ $field === 'emergency_contact_name' ? 80 : 30 }}" value="{{ old($field, $user->$field) }}" class="w-full rounded-2xl border-slate-200 text-sm" @error($field) aria-invalid="true" @enderror></div>
                @endforeach
                <p class="ui-help">以上聯絡資訊會同步更新至你的會員資料。</p>
            </fieldset>
            <fieldset @disabled(!$canFill) class="ui-card space-y-4"><legend class="sr-only">本次行程需求</legend><h3 class="font-semibold text-slate-950">02 · 本次行程需求</h3><p class="text-xs leading-5 text-slate-500">以下皆可選填，內容僅供管理員行前準備。沒有特別需求可留白。</p>
                @foreach(['dietary_restrictions' => '飲食需求', 'health_notes' => '健康與行走注意事項', 'special_requests' => '特殊需求', 'notes' => '其他備註'] as $field => $label)
                    <div><label for="{{ $field }}" class="ui-label">{{ $label }}</label><textarea id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="500" class="w-full">{{ old($field, $registration?->$field) }}</textarea></div>
                @endforeach
            </fieldset>
            @if($canFill)<button class="ui-btn-primary w-full">{{ $registration ? '更新報名資料' : '送出報名資料' }}</button>@endif
        </form>
        <a href="{{ $user->is_admin ? route('admin.registrations.show', [$type, $activity->id]) : route('lotteries.yushan', $type === 'wish' ? ['wish' => $activity->id] : []) }}" class="ui-btn-ghost w-full">{{ $user->is_admin ? '返回後台' : '返回行程列表' }}</a>
    </div></div>
</x-app-layout>
