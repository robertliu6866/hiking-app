<nav class="border-b border-emerald-100 bg-white">
    <div class="mx-auto flex h-16 w-full {{ ($wide ?? false) ? 'max-w-5xl' : 'max-w-[430px]' }} items-center justify-between px-4">
        <a href="{{ route('lotteries.yushan') }}" class="font-semibold text-emerald-700">
            劉里長登山社
        </a>

        <div class="flex items-center gap-3 text-sm">
            <a href="{{ route('lotteries.yushan') }}" class="font-medium text-slate-700">
                許願
            </a>
            <a href="{{ route('dashboard') }}" class="font-medium text-slate-700">
                我的許願
            </a>
            <a href="{{ route('member-center') }}" class="font-medium text-slate-700">
                會員
            </a>
            <a href="{{ route('trips.index') }}" class="font-medium text-slate-700">
                行程
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="font-medium text-slate-400">
                    登出
                </button>
            </form>
        </div>
    </div>
    @if(auth()->user()?->is_admin)
        <div class="border-t border-emerald-100 bg-emerald-50 px-4 py-3">
            <a href="{{ route('admin.trips.index') }}" class="mx-auto flex {{ ($wide ?? false) ? 'max-w-5xl' : 'max-w-[430px]' }} items-center justify-between gap-3 rounded-2xl border border-emerald-200 bg-white px-4 py-3 text-emerald-800 shadow-sm focus:outline-none focus:ring-2 focus:ring-emerald-400">
                <span><span class="block text-sm font-semibold">管理後台</span><span class="mt-1 block text-xs text-emerald-700">報名進度 · 團員資料 · 報名表單</span></span>
                <span aria-hidden="true" class="text-xl">→</span>
            </a>
        </div>
    @endif
</nav>
