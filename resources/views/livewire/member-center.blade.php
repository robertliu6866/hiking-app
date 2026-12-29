<div class="page-shell">
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-5 sm:px-6">
        @if (session()->has('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        {{-- Avatar Section --}}
        <section class="ui-card">
            <div class="flex flex-col items-center text-center">
                <div class="relative group">
                    <img
                        src="{{ $avatar ? $avatar->temporaryUrl() : $user->avatar_url . '?v=' . $user->updated_at?->timestamp }}"
                        alt="會員頭像"
                        class="h-24 w-24 rounded-full border-4 border-white object-cover shadow-sm"
                    >
                    <label class="absolute inset-0 flex items-center justify-center rounded-full bg-black/40 opacity-0 group-hover:opacity-100 cursor-pointer transition-opacity">
                        <svg class="h-6 w-6 text-white" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 015.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 002.25 2.25h15A2.25 2.25 0 0021.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 00-1.134-.175 2.31 2.31 0 01-1.64-1.055l-.822-1.316a2.192 2.192 0 00-1.736-1.039 48.774 48.774 0 00-5.232 0 2.192 2.192 0 00-1.736 1.039l-.821 1.316z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 11-9 0 4.5 4.5 0 019 0zM18.75 10.5h.008v.008h-.008V10.5z" />
                        </svg>
                        <input type="file" wire:model="avatar" accept="image/jpeg,image/png,image/webp" class="absolute inset-0 opacity-0 cursor-pointer">
                    </label>
                </div>
                <div wire:loading wire:target="avatar" class="mt-2 text-xs text-slate-500">上傳中...</div>
                @error('avatar')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror

                <h2 class="mt-3 text-lg font-semibold text-slate-950">{{ $user->name }}</h2>
                <p class="text-sm text-slate-500">{{ $user->email }}</p>

                @if(\App\Support\PersonalProfile::complete($user))
                    <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700">
                        <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" /></svg>
                        資料已完成
                    </span>
                @else
                    <span class="mt-2 inline-flex items-center gap-1 rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">
                        尚未完成資料
                    </span>
                @endif
            </div>
        </section>

        @if(! $editing)
            {{-- View Mode --}}
            <section class="ui-card">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <p class="text-sm font-medium text-slate-950">目前權限</p>
                        <p class="mt-1 text-sm text-slate-500">
                            @switch($user->member_level)
                                @case('trial_organizer') Lv.2 試用揪團者：限低難度、白天一日團 @break
                                @case('participant') Lv.1 參與者：可報名一般團 @break
                                @default Lv.0 新會員：可報名新手團
                            @endswitch
                        </p>
                    </div>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">{{ $user->member_level === 'new_member' ? 'Lv.0' : ($user->member_level === 'participant' ? 'Lv.1' : 'Lv.2') }}</span>
                </div>
            </section>

            @livewire(\App\Livewire\ExperienceApplicationForm::class)

            @livewire(\App\Livewire\BaiyueProgressPanel::class)

            @include('profile.partials.personal-summary')
            <section class="ui-card"><h3 class="font-semibold text-slate-900">登山補充資料</h3><p class="mt-3 text-sm text-slate-600">登山年資：{{ $user->hiking_experience ?: '未填寫' }} · 血型：{{ $user->blood_type ?: '未填寫' }}</p>@if($user->bio)<p class="mt-3 whitespace-pre-line text-sm text-slate-600">{{ $user->bio }}</p>@endif</section>
        @else
            <form wire:submit="save" class="space-y-5">
                <div class="flex items-center justify-between"><h2 class="text-xl font-semibold text-slate-950">編輯個人資料</h2><button type="button" wire:click="toggleEdit" class="ui-btn-ghost">取消編輯</button></div>
                @if($errors->any())<p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">請確認下方標示的必填欄位與格式。</p>@endif
                @include('profile.partials.personal-fields')
                @include('profile.partials.hiking-details')
                <button type="submit" wire:loading.attr="disabled" wire:target="avatar,save" class="ui-btn-primary w-full"><span wire:loading.remove wire:target="save">儲存資料</span><span wire:loading wire:target="save">儲存中…</span></button>
            </form>
        @endif
    </div>
</div>
