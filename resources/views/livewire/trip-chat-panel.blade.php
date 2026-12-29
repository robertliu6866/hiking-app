@if ($this->canAccess())
    <div x-data="{
        open: false,
        notice: '',
        scrollMessages() { this.$nextTick(() => { const el = this.$refs.messages; if (el) el.scrollTop = el.scrollHeight; }); },
        init() {
            this.scrollMessages();
            if (window.Echo) {
                window.Echo.private('trip.{{ $trip->id }}')
                    .listen('.trip.chat.message.sent', () => {
                        $wire.$refresh();
                        this.scrollMessages();
                    });
            }
        }
    }" x-init="init()"
        x-on:trip-chat-opened.window="open = true; scrollMessages()"
        x-on:trip-chat-message-sent.window="scrollMessages()"
        x-on:trip-chat-invited.window="notice = $event.detail.name + ' 已加入邀請名單'; setTimeout(() => notice = '', 2600)">

        <button type="button" x-on:click="open = true; scrollMessages()" class="fixed bottom-5 right-5 z-40 flex h-14 items-center gap-2 rounded-full bg-emerald-700 px-5 text-sm font-semibold text-white shadow-xl hover:bg-emerald-800">
            <span aria-hidden="true">💬</span>
            團內聊天室
        </button>

        <div x-cloak x-show="open" x-transition.opacity class="fixed inset-0 z-50 flex items-end justify-center bg-slate-950/40 p-0 sm:items-center sm:p-6" role="dialog" aria-modal="true">
            <div x-on:click.outside="open = false" class="flex h-[88vh] w-full max-w-lg flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:h-[640px] sm:rounded-3xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                    <div>
                        <p class="text-xs font-medium text-emerald-700">團內即時溝通</p>
                        <h2 class="mt-0.5 text-lg font-semibold text-slate-950">{{ $trip->title }}</h2>
                    </div>
                    <button type="button" x-on:click="open = false" class="grid h-9 w-9 place-items-center rounded-full bg-slate-100 text-slate-600" aria-label="關閉">×</button>
                </div>

                <div x-show="notice" x-text="notice" class="mx-4 mt-3 rounded-xl bg-emerald-50 px-3 py-2 text-sm text-emerald-700"></div>

                @if ($canInvite)
                    <div class="border-b border-slate-100 px-4 py-3">
                        <form wire:submit="inviteByEmail" class="flex gap-2">
                            <input wire:model="inviteEmail" type="email" placeholder="受邀會員 Email" class="min-w-0 flex-1 rounded-xl border-slate-200 text-sm">
                            <button type="submit" class="rounded-xl bg-slate-900 px-3 text-sm font-semibold text-white">邀請</button>
                        </form>
                        @error('inviteEmail') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                        @if ($invitations->isNotEmpty())
                            <p class="mt-2 text-xs text-slate-500">已邀請：{{ $invitations->pluck('invitee.name')->filter()->implode('、') }}</p>
                        @endif
                    </div>
                @endif

                <div x-ref="messages" class="flex-1 space-y-3 overflow-y-auto px-4 py-4" wire:poll.30s>
                    @forelse ($messages as $message)
                        @php $mine = (int) $message->user_id === (int) auth()->id(); @endphp
                        <div class="flex {{ $mine ? 'justify-end' : 'justify-start' }}">
                            <div class="max-w-[82%]">
                                <p class="mb-1 {{ $mine ? 'text-right' : '' }} text-[11px] text-slate-400">{{ $mine ? '我' : $message->user->name }} · {{ $message->created_at->format('m/d H:i') }}</p>
                                <div class="whitespace-pre-wrap break-words rounded-2xl px-3 py-2 text-sm leading-6 {{ $mine ? 'rounded-br-md bg-emerald-700 text-white' : 'rounded-bl-md bg-slate-100 text-slate-800' }}">{{ $message->body }}</div>
                            </div>
                        </div>
                    @empty
                        <div class="grid h-full place-items-center text-center text-sm text-slate-400">目前還沒有訊息<br>先跟團員打個招呼吧</div>
                    @endforelse
                </div>

                <form wire:submit="sendMessage" class="border-t border-slate-100 p-4">
                    <div class="flex items-end gap-2">
                        <textarea wire:model="draft" rows="2" maxlength="1000" placeholder="輸入訊息…" class="min-h-[44px] flex-1 resize-none rounded-2xl border-slate-200 text-sm"></textarea>
                        <button type="submit" class="h-11 rounded-2xl bg-emerald-700 px-4 text-sm font-semibold text-white hover:bg-emerald-800">送出</button>
                    </div>
                    @error('draft') <p class="mt-2 text-xs text-red-600">{{ $message }}</p> @enderror
                </form>
            </div>
        </div>
    </div>
@endif
