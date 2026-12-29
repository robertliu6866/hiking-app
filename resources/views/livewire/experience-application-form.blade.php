<div class="contents">
@if ($latestApplication?->status !== \App\Models\ExperienceApplication::STATUS_APPROVED)
    <section class="ui-card space-y-4">
    <div>
        <p class="text-sm font-medium text-slate-950">經驗資格申請</p>
        <p class="mt-1 text-sm leading-6 text-slate-500">已有登山或帶團經驗？送審後可提前取得參與者或試用揪團權限。資格不代表平台的安全或專業認證。</p>
    </div>

    @if (session()->has('experience_application_success'))
        <div class="rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('experience_application_success') }}</div>
    @endif

    @if ($latestApplication?->status === 'pending')
        <div class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-3 text-sm text-amber-800">
            你的申請正在審核中。審核完成後，結果會顯示在這裡。
        </div>
    @else
        @if ($latestApplication?->status === 'rejected')
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-sm text-slate-600">
                上次申請尚未核准：{{ $latestApplication->review_note }} 你可補充資料後再次申請。
            </div>
        @endif

        <form wire:submit="submit" class="space-y-4">
            <div>
                <label class="ui-label">想申請的權限</label>
                <select wire:model="requested_level" class="w-full">
                    <option value="participant">Lv.1 參與者：可報名一般團</option>
                    <option value="trial_organizer">Lv.2 試用揪團者：僅限低難度、白天一日團</option>
                </select>
                @error('requested_level') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="ui-label">登山年資</label>
                    <input wire:model="hiking_years" type="text" placeholder="例如：3 年" class="w-full">
                    @error('hiking_years') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="ui-label">過往活動次數</label>
                    <input wire:model="activity_count" type="number" min="0" placeholder="例如：20" class="w-full">
                </div>
                <div>
                    <label class="ui-label">最長距離（km）</label>
                    <input wire:model="longest_distance_km" type="number" min="1" class="w-full">
                </div>
                <div>
                    <label class="ui-label">最高爬升（m）</label>
                    <input wire:model="highest_elevation_gain_m" type="number" min="1" class="w-full">
                </div>
            </div>

            <div>
                <label class="ui-label">經驗說明</label>
                <textarea wire:model="experience_summary" rows="4" class="w-full" placeholder="請說明常走路線、近期活動，以及申請帶團時的帶隊經驗。至少 30 字。"></textarea>
                @error('experience_summary') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="ui-label">佐證連結（選填）</label>
                <input wire:model="evidence_url" type="url" class="w-full" placeholder="活動紀錄、社群貼文或公開相簿連結">
                @error('evidence_url') <p class="mt-1 text-sm text-red-500">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="ui-btn-primary w-full" wire:loading.attr="disabled">送出資格申請</button>
        </form>
    @endif
    </section>
@endif
</div>
