<section class="ui-card space-y-5">
    <div>
        <p class="text-sm font-medium text-slate-950">我的登山模式</p>
        <p class="mt-1 text-sm leading-6 text-slate-500">模式只影響推薦與個人頁呈現，不會改變你的安全權限或可參加的行程。</p>
    </div>

    <div class="grid grid-cols-2 gap-3">
        <button
            type="button"
            wire:click="choosePath('casual')"
            @class([
                'rounded-2xl border p-4 text-left transition',
                'border-emerald-400 bg-emerald-50 ring-1 ring-emerald-200' => $user->hiking_path === 'casual',
                'border-slate-200 bg-white hover:border-emerald-200' => $user->hiking_path !== 'casual',
            ])
        >
            <span class="text-lg">🌿</span>
            <span class="mt-2 block text-sm font-semibold text-slate-950">休閒出發</span>
            <span class="mt-1 block text-xs leading-5 text-slate-500">健康、放鬆，想爬就約。</span>
        </button>
        <button
            type="button"
            wire:click="choosePath('baiyue')"
            @class([
                'rounded-2xl border p-4 text-left transition',
                'border-amber-400 bg-amber-50 ring-1 ring-amber-200' => $user->hiking_path === 'baiyue',
                'border-slate-200 bg-white hover:border-amber-200' => $user->hiking_path !== 'baiyue',
            ])
        >
            <span class="text-lg">🏔️</span>
            <span class="mt-2 block text-sm font-semibold text-slate-950">百岳計畫</span>
            <span class="mt-1 block text-xs leading-5 text-slate-500">有目標地累積，找能力相近的夥伴。</span>
        </button>
    </div>

    <div class="rounded-2xl bg-slate-50 px-4 py-3">
        <div class="flex items-end justify-between gap-3">
            <div>
                <p class="text-xs font-medium text-slate-500">百岳完成進度</p>
                <p class="mt-1 text-2xl font-semibold text-slate-950">{{ $completedCount }} <span class="text-sm font-medium text-slate-500">/ 100 座</span></p>
            </div>
            <p class="text-sm text-slate-500">{{ $plannedCount }} 座想爬</p>
        </div>
        <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
            <div class="h-full rounded-full bg-amber-500" style="width: {{ min(100, $completedCount) }}%"></div>
        </div>
    </div>

    <form wire:submit="saveProgress" class="space-y-3 border-t border-slate-100 pt-5">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h3 class="text-sm font-semibold text-slate-950">更新百岳紀錄</h3>
                <p class="mt-1 text-xs leading-5 text-slate-500">紀錄是個人經驗資訊，不等同高山行程資格。</p>
            </div>
        </div>

        <select wire:model="peakName" class="w-full">
            <option value="">選擇一座百岳</option>
            @foreach ($peaks as $peak)
                <option value="{{ $peak['name'] }}">{{ $peak['name'] }} · {{ number_format($peak['elevation']) }}m</option>
            @endforeach
        </select>
        @error('peakName') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

        <div class="grid grid-cols-2 gap-3">
            <select wire:model.live="recordStatus" class="w-full">
                <option value="planned">想爬</option>
                <option value="completed">已完成</option>
            </select>
            @if ($recordStatus === 'completed')
                <input type="date" wire:model="completedAt" max="{{ now()->toDateString() }}" class="w-full" aria-label="完成日期">
            @else
                <div class="flex items-center rounded-xl bg-slate-50 px-3 text-sm text-slate-500">加入目標清單</div>
            @endif
        </div>
        @error('completedAt') <p class="text-sm text-red-600">{{ $message }}</p> @enderror

        <button type="submit" class="ui-btn-primary w-full">儲存百岳紀錄</button>
    </form>

    @if ($progress->isNotEmpty())
        <div class="space-y-2 border-t border-slate-100 pt-5">
            <h3 class="text-sm font-semibold text-slate-950">我的百岳清單</h3>
            @foreach ($progress as $item)
                <div class="flex items-center justify-between gap-3 rounded-2xl bg-slate-50 px-4 py-3">
                    <div>
                        <p class="text-sm font-medium text-slate-900">{{ $item->peak_name }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            @if ($item->status === \App\Models\BaiyueProgress::STATUS_COMPLETED)
                                已完成{{ $item->completed_at ? ' · '.$item->completed_at->format('Y/m/d') : '' }}
                            @else
                                想爬
                            @endif
                        </p>
                    </div>
                    <button type="button" wire:click="removeProgress({{ $item->id }})" wire:confirm="確定要移除這筆紀錄嗎？" class="text-sm font-medium text-slate-400 hover:text-red-600">移除</button>
                </div>
            @endforeach
        </div>
    @endif
</section>
