<?php

namespace App\Services;

use App\Models\User;

class MemberProfileData
{
    /** Load current profile statistics in one query, regardless of avatar count. */
    public function forUsers(iterable $users): array
    {
        $ids = collect($users)->filter()->pluck('id')->unique()->values();
        if ($ids->isEmpty()) {
            return [];
        }
        $viewerId = auth()->id();
        $query = User::query()->select('id')->whereKey($ids)
            ->withCount(['joinedTrips', 'trips', 'followers']);
        if ($viewerId) {
            $query->withExists(['followers as is_following' => fn ($query) => $query->where('user_follows.follower_id', $viewerId)]);
        }

        return $query->get()->mapWithKeys(fn (User $user) => [$user->id => [
            'joined' => $user->joined_trips_count,
            'hosted' => $user->trips_count,
            'followers' => $user->followers_count,
            'is_self' => $viewerId === $user->id,
            'is_following' => $viewerId !== $user->id && (bool) $user->is_following,
        ]])->all();
    }
}
