<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomPolicy extends Model
{

    protected $fillable = ['room_id', 'reservable', 'allowed_purposes', 'max_active_per_user', 'max_duration_minutes', 'advance_days', 'buffer_minutes'];
    protected function casts(): array { return ['reservable' => 'boolean', 'allowed_purposes' => 'array', 'max_active_per_user' => 'integer', 'max_duration_minutes' => 'integer', 'advance_days' => 'integer', 'buffer_minutes' => 'integer']; }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
}
