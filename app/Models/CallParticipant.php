<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CallParticipant extends Model
{
    public const ONLINE_SECONDS = 20;

    protected $fillable = [
        'call_id',
        'user_id',
        'session',
        'joined_at',
        'last_seen_at',
        'left_at',
        'reminded_at',
    ];

    protected $casts = [
        'joined_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'left_at' => 'datetime',
        'reminded_at' => 'datetime',
    ];

    public function call(): BelongsTo
    {
        return $this->belongsTo(Call::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * People whose browser is in the call right now
     */
    public function scopeOnline(Builder $query): void
    {
        $query->whereNull('left_at')->where('last_seen_at', '>', now()->subSeconds(self::ONLINE_SECONDS));
    }
}
