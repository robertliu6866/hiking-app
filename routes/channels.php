<?php

use App\Models\Trip;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('trip.{tripId}', function ($user, $tripId) {
    $trip = Trip::query()->with(['participants', 'chatInvitations'])->find($tripId);

    if (! $trip) {
        return false;
    }

    if ((int) $trip->user_id === (int) $user->id) {
        return ['id' => $user->id, 'name' => $user->name];
    }

    if ($trip->participants->contains('id', $user->id)) {
        return ['id' => $user->id, 'name' => $user->name];
    }

    if ($trip->chatInvitations->contains('invitee_id', $user->id)) {
        return ['id' => $user->id, 'name' => $user->name];
    }

    return false;
});
