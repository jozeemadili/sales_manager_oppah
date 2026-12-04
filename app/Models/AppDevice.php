<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A phone that can receive push messages (Firebase token) for one user. */
class AppDevice extends Model
{
    protected $table = 'app_devices';

    protected $casts = ['user_id' => 'int', 'token_id' => 'int', 'last_seen_at' => 'datetime'];

    protected $fillable = ['user_id', 'token_id', 'fcm_token', 'platform', 'lang', 'app_version', 'last_seen_at'];
}
