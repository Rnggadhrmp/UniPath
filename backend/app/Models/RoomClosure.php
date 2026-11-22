<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomClosure extends Model
{

    protected $fillable = ['room_id', 'facility_report_id', 'starts_at', 'ends_at', 'restriction', 'reason', 'created_by_user_id', 'is_active'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'is_active' => 'boolean']; }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function facilityReport(): BelongsTo { return $this->belongsTo(FacilityReport::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by_user_id'); }
}
