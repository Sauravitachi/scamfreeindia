<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CallSignal extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'call_id',
        'from_user_id',
        'to_user_id',
        'from_session',
        'to_session',
        'type',
        'data',
    ];
}
