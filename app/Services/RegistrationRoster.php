<?php

namespace App\Services;

use App\Models\Trip;
use App\Models\TripOrder;
use App\Models\TripWish;
use App\Models\User;
use App\Support\PersonalProfile;
use Illuminate\Support\Collection;

class RegistrationRoster
{
    public const LABELS = [
        'joined' => '已加入',
        'pending' => '待付款',
        'canceled' => '已取消',
        'failed' => '付款失敗',
        'expired' => '付款逾期',
        'form_only' => '僅填資料',
    ];

    public function activity(string $type, int $id): Trip|TripWish
    {
        abort_unless(in_array($type, ['wish', 'trip'], true), 404);

        return $type === 'wish' ? TripWish::findOrFail($id) : Trip::findOrFail($id);
    }

    public function title(Trip|TripWish $activity): string
    {
        return $activity instanceof TripWish ? $activity->mountain : $activity->title;
    }

    public function canFill(Trip|TripWish $activity, User $user): bool
    {
        if ($activity instanceof TripWish) {
            return $activity->users()->whereKey($user->id)->exists();
        }

        if ($activity->participants()->whereKey($user->id)->exists()) {
            return true;
        }
        $order = $activity->orders()->where('user_id', $user->id)->latest('id')->first();

        return $order && in_array($order->status, TripOrder::RESERVED_STATUSES, true)
            && (! $order->expires_at || $order->expires_at->isFuture());
    }

    public function rows(Trip|TripWish $activity): Collection
    {
        $activity->load('registrations');
        $registrations = $activity->registrations->keyBy('user_id');
        $orders = collect();
        $memberships = collect();
        $participantIds = [];

        if ($activity instanceof TripWish) {
            $activity->load('allUsers');
            $users = $activity->allUsers;
            $memberships = $users->keyBy('id');
        } else {
            $activity->load(['participants', 'orders' => fn ($query) => $query
                ->select('id', 'trip_id', 'user_id', 'merchant_order_id', 'amount', 'status', 'expires_at')
                ->with('user')]);
            $orders = $activity->orders->sortByDesc('id')->unique('user_id')->keyBy('user_id');
            $users = $activity->participants->merge($activity->orders->pluck('user'));
            $participantIds = array_fill_keys($activity->participants->modelKeys(), true);
        }

        // Keep saved forms visible even if a member later leaves an activity.
        $formUsers = User::whereIn('id', $registrations->keys())->get();

        return $users->merge($formUsers)->unique('id')->map(function (User $user) use ($activity, $registrations, $orders, $memberships, $participantIds) {
            $registration = $registrations->get($user->id);
            $order = $orders->get($user->id);
            if ($activity instanceof TripWish) {
                $membership = $memberships->get($user->id);
                $status = $membership ? $membership->pivot->status : 'form_only';
            } else {
                $status = isset($participantIds[$user->id]) ? 'joined' : match ($order?->status) {
                    'pending', 'line_pay_pending', 'bank_transfer_pending' => $order->expires_at?->isPast() ? 'expired' : 'pending',
                    'canceled', 'paid' => 'canceled',
                    'failed' => 'failed',
                    default => 'form_only',
                };
            }
            $missing = collect(PersonalProfile::labels())->filter(
                fn ($label, $field) => blank($user->getAttribute($field))
            )->values();
            if (! $registration) {
                $missing->push('報名資料表');
            }
            $missing = $missing->all();

            return compact('user', 'registration', 'order', 'status', 'missing') + [
                'status_label' => self::LABELS[$status] ?? $status,
                'complete' => $missing === [],
            ];
        })->sortBy(fn ($row) => $row['user']->name)->values();
    }
}
