<section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="flex items-center justify-between bg-[#455376] px-5 py-4 text-white"><h2 class="text-lg font-semibold">隊員資料</h2>@if(isset($editing))<button type="button" wire:click="toggleEdit" class="rounded-lg border border-white/40 px-3 py-1 text-sm focus:outline-none focus:ring-2 focus:ring-white">編輯資料</button>@else<a href="{{ route('profile.edit') }}" class="rounded-lg border border-white/40 px-3 py-1 text-sm">編輯資料</a>@endif</div>
    <dl class="grid gap-x-8 gap-y-4 p-5 sm:grid-cols-2">
        @foreach(['姓名' => $user->name, '電話' => $user->telephone, '手機' => $user->phone, 'Email' => $user->email, '國籍' => $user->nationality, '證件類型' => ['national_id' => '身分證', 'passport' => '護照', 'resident_permit' => '居留證'][$user->document_type] ?? null, '證件號碼' => $user->masked_identity_number, '性別' => $user->gender, '生日' => $user->birth_date?->format('Y-m-d'), '年齡' => $user->birth_date?->age ?? $user->age, '緊急聯絡人' => $user->emergency_contact_name, '緊急聯絡電話' => $user->emergency_contact_phone] as $label => $value)
            <div class="min-w-0 border-b border-slate-100 pb-3"><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ filled($value) ? $value : '尚未填寫' }}</dd></div>
        @endforeach
        <div class="min-w-0 sm:col-span-2"><dt class="text-xs text-slate-500">聯絡地址</dt><dd class="mt-1 break-words text-sm font-medium text-slate-900">{{ $user->address ?: '尚未填寫' }}</dd></div>
    </dl>
</section>
