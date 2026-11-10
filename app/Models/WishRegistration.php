<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WishRegistration extends Model
{
    protected $fillable = ['trip_wish_id', 'user_id', 'dietary_restrictions', 'health_notes', 'special_requests', 'notes'];
}
