<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One notification in a user's "Arifa" list. Texts are "English / Kiswahili". */
class AppNotification extends Model
{
    protected $table = 'app_notifications';

    protected $casts = ['user_id' => 'int', 'data' => 'array', 'pushed' => 'bool', 'read_at' => 'datetime'];

    protected $fillable = ['user_id', 'type', 'title', 'body', 'data', 'dedupe_key', 'pushed', 'read_at'];
}
