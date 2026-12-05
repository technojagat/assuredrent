<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// add/update by tanmay das 29-08-26: one row per notification a user has dismissed --
// see the create migration for why the notifications themselves aren't stored.
class NotificationDismissal extends Model
{
    protected $fillable = ['user_id', 'notification_key'];
}
