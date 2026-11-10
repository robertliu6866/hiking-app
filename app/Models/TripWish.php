<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TripWish extends Model
{
    protected $fillable = [
        'user_id',
        'mountain',
        'wished_date',
        'route_mode',
        'note',
        'homepage_group',
        'guided_days',
        'expected_participants',
    ];

    protected $casts = [
        'wished_date' => 'date',
        'guided_days' => 'integer',
        'expected_participants' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->wherePivot('status', 'joined')
            ->withPivot('status')
            ->withTimestamps();
    }

    public function allUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('status')
            ->withTimestamps();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(WishRegistration::class);
    }
}
