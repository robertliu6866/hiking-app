<?php

namespace App\Livewire;

use App\Events\TripChatMessageSent;
use App\Models\Trip;
use App\Models\TripChatInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TripChatPanel extends Component
{
    #[Locked]
    public int $tripId;

    public string $draft = '';
    public string $inviteEmail = '';

    public function mount(int $tripId): void
    {
        $this->tripId = $tripId;
    }

    public function openChat(): void
    {
        abort_unless($this->canAccess(), 403);
        $this->dispatch('trip-chat-opened');
    }

    public function sendMessage(): void
    {
        abort_unless($this->canAccess(), 403);

        $validated = $this->validate([
            'draft' => ['required', 'string', 'max:1000'],
        ], [
            'draft.required' => '請輸入訊息',
            'draft.max' => '訊息最多 1000 字',
        ]);

        $message = $this->trip()->chatMessages()->create([
            'user_id' => auth()->id(),
            'body' => trim($validated['draft']),
        ]);

        $this->draft = '';
        broadcast(new TripChatMessageSent($message))->toOthers();
        $this->dispatch('trip-chat-message-sent');
    }

    public function inviteByEmail(): void
    {
        $trip = $this->trip();
        $user = auth()->user();

        abort_unless((int) $trip->user_id === (int) $user->id || $user->is_admin, 403);

        $this->validate([
            'inviteEmail' => ['required', 'email', 'max:255'],
        ], [
            'inviteEmail.required' => '請輸入受邀者 Email',
            'inviteEmail.email' => '請輸入有效的 Email',
        ]);

        $invitee = User::query()->where('email', $this->inviteEmail)->first();

        if (! $invitee) {
            $this->addError('inviteEmail', '找不到此 Email 的會員');
            return;
        }

        if ((int) $invitee->id === (int) $trip->user_id || $trip->participants()->whereKey($invitee->id)->exists()) {
            $this->addError('inviteEmail', '此會員已是主辦者或參加者');
            return;
        }

        TripChatInvitation::query()->updateOrCreate(
            ['trip_id' => $trip->id, 'invitee_id' => $invitee->id],
            [
                'inviter_id' => $user->id,
                'status' => 'pending',
                'responded_at' => null,
            ]
        );

        $this->inviteEmail = '';
        $this->dispatch('trip-chat-invited', name: $invitee->name);
    }

    public function render()
    {
        $trip = $this->trip();
        $messages = $trip->chatMessages()
            ->with('user')
            ->latest()
            ->take(50)
            ->get()
            ->reverse()
            ->values();

        $user = auth()->user();
        $canInvite = (int) $trip->user_id === (int) $user->id || (bool) $user->is_admin;

        return view('livewire.trip-chat-panel', [
            'trip' => $trip,
            'messages' => $messages,
            'canInvite' => $canInvite,
            'invitations' => $canInvite
                ? $trip->chatInvitations()->with('invitee')->latest()->get()
                : collect(),
        ]);
    }

    private function trip(): Trip
    {
        return Trip::query()
            ->with(['participants'])
            ->findOrFail($this->tripId);
    }

    public function canAccess(): bool
    {
        $trip = $this->trip();
        $user = auth()->user();

        if (! $user) {
            return false;
        }

        if ((int) $trip->user_id === (int) $user->id || (bool) $user->is_admin) {
            return true;
        }

        if ($trip->participants()->whereKey($user->id)->exists()) {
            return true;
        }

        return TripChatInvitation::query()
            ->where('trip_id', $trip->id)
            ->where('invitee_id', $user->id)
            ->exists();
    }
}
