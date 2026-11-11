<div class="page-shell">
    <div class="mx-auto max-w-5xl space-y-5 px-4 py-5 sm:px-6">
        <div>
            <h1 class="text-xl font-semibold text-slate-950">編輯資料</h1>
            <p class="ui-muted mt-1">讓同行山友快速了解你的經驗與聯絡資訊。</p>
        </div>

        @if (session()->has('success'))
            <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">
                {{ session('success') }}
            </div>
        @endif

        <section class="ui-card">
            <div class="flex items-center gap-4">
                <img
                    src="{{ $avatar ? $avatar->temporaryUrl() : $user->avatar_url . '?v=' . $user->updated_at?->timestamp }}"
                    alt="會員頭像"
                    class="h-20 w-20 rounded-full border-4 border-white object-cover shadow-sm"
                >

                <div class="min-w-0 flex-1">
                    <label class="ui-label">頭像</label>
                    <input
                        type="file"
                        wire:model="avatar"
                        accept="image/jpeg,image/png,image/webp"
                        class="block w-full text-sm text-slate-600 file:mr-3 file:rounded-full file:border-0 file:bg-emerald-50 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-emerald-700"
                    >
                    <div wire:loading wire:target="avatar" class="ui-help">
                        圖片上傳中...
                    </div>
                    @error('avatar')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </section>

        <form wire:submit="save" class="space-y-5">
            @if($errors->any())<p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700">請確認下方標示的必填欄位與格式。</p>@endif
            @include('profile.partials.personal-fields')
            @include('profile.partials.hiking-details')
            <section class="ui-card space-y-4"><h2 class="font-semibold text-slate-900">登山偏好</h2>
            <div class="rounded-3xl bg-emerald-50 px-4 py-3 text-sm leading-6 text-emerald-800">
                這些偏好會用來排序與標記行程，讓活動卡片顯示「為什麼適合你」。
            </div>

            <div>
                <label class="ui-label">偏好地區</label>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['北部', '中部', '南部', '東部', '離島'] as $region)
                        <button
                            type="button"
                            wire:click="togglePreference('preferred_regions', @js($region))"
                            @class([
                                'flex min-h-11 items-center justify-center rounded-2xl border px-3 py-2 text-sm font-medium transition',
                                'border-emerald-300 bg-emerald-50 text-emerald-700' => in_array($region, $preferred_regions, true),
                                'border-slate-200 bg-white text-slate-700' => ! in_array($region, $preferred_regions, true),
                            ])
                        >
                            {{ $region }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="ui-label">可出發時間</label>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['weekday' => '平日', 'weekend' => '週末', 'holiday' => '連假'] as $value => $label)
                        <button
                            type="button"
                            wire:click="togglePreference('available_days', @js($value))"
                            @class([
                                'flex min-h-11 items-center justify-center rounded-2xl border px-3 py-2 text-sm font-medium transition',
                                'border-emerald-300 bg-emerald-50 text-emerald-700' => in_array($value, $available_days, true),
                                'border-slate-200 bg-white text-slate-700' => ! in_array($value, $available_days, true),
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="ui-label">交通方式</label>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['drive' => '自駕', 'carpool' => '可共乘', 'public_transport' => '大眾運輸'] as $value => $label)
                        <button
                            type="button"
                            wire:click="togglePreference('transport_modes', @js($value))"
                            @class([
                                'flex min-h-11 items-center justify-center rounded-2xl border px-3 py-2 text-sm font-medium transition',
                                'border-emerald-300 bg-emerald-50 text-emerald-700' => in_array($value, $transport_modes, true),
                                'border-slate-200 bg-white text-slate-700' => ! in_array($value, $transport_modes, true),
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="ui-label">偏好路線</label>
                <div class="grid grid-cols-3 gap-2">
                    @foreach (['single' => '單攻', 'traverse' => '縱走', 'custom' => '自由'] as $value => $label)
                        <button
                            type="button"
                            wire:click="togglePreference('preferred_route_modes', @js($value))"
                            @class([
                                'flex min-h-11 items-center justify-center rounded-2xl border px-3 py-2 text-sm font-medium transition',
                                'border-emerald-300 bg-emerald-50 text-emerald-700' => in_array($value, $preferred_route_modes, true),
                                'border-slate-200 bg-white text-slate-700' => ! in_array($value, $preferred_route_modes, true),
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div>
                <label class="ui-label">登山風格</label>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (['slow' => '慢慢走', 'photo' => '拍照', 'training' => '訓練配速', 'newbie_friendly' => '新手友善', 'challenge' => '挑戰型'] as $value => $label)
                        <button
                            type="button"
                            wire:click="togglePreference('hiking_styles', @js($value))"
                            @class([
                                'flex min-h-11 items-center justify-center rounded-2xl border px-3 py-2 text-sm font-medium transition',
                                'border-emerald-300 bg-emerald-50 text-emerald-700' => in_array($value, $hiking_styles, true),
                                'border-slate-200 bg-white text-slate-700' => ! in_array($value, $hiking_styles, true),
                            ])
                        >
                            {{ $label }}
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="ui-label">最低難度</label>
                    <select wire:model.defer="preferred_difficulty_min" class="w-full">
                        <option value="">不限</option>
                        @for ($level = 1; $level <= 5; $level++)
                            <option value="{{ $level }}">{{ $level }}</option>
                        @endfor
                    </select>
                </div>

                <div>
                    <label class="ui-label">最高難度</label>
                    <select wire:model.defer="preferred_difficulty_max" class="w-full">
                        <option value="">不限</option>
                        @for ($level = 1; $level <= 5; $level++)
                            <option value="{{ $level }}">{{ $level }}</option>
                        @endfor
                    </select>
                </div>
            </div>

            </section>
            <button type="submit" wire:loading.attr="disabled" wire:target="avatar,save" class="ui-btn-primary w-full"><span wire:loading.remove wire:target="save">儲存資料</span><span wire:loading wire:target="save">儲存中…</span></button>
        </form>
    </div>
</div>
