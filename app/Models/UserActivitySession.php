<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class UserActivitySession extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['session_key'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime', 'login_at' => 'datetime', 'last_seen_at' => 'datetime',
            'expires_at' => 'datetime', 'ended_at' => 'datetime', 'logout_at' => 'datetime',
            'location_reported_at' => 'datetime', 'battery_reported_at' => 'datetime',
            'latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'battery' => 'integer',
        ];
    }

    public function runtimeSeconds(): int
    {
        $end = $this->ended_at ?? ($this->expires_at->isPast() ? $this->expires_at : Carbon::now());

        return max(0, (int) $this->started_at->diffInSeconds($end, false));
    }

    public function sessionStatus(): string
    {
        return $this->end_reason ?? ($this->expires_at->isPast() ? 'timeout' : 'online');
    }
}
