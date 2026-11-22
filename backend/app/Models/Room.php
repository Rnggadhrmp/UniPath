<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Room extends Model
{
    use SoftDeletes;
    protected $fillable = ['floor_id', 'code', 'name', 'room_type', 'capacity', 'operational_status', 'photo_path', 'description', 'is_active'];
    protected function casts(): array { return ['capacity' => 'integer', 'is_active' => 'boolean']; }
    public function floor(): BelongsTo { return $this->belongsTo(Floor::class); }
    public function navigationNodes(): HasMany { return $this->hasMany(NavigationNode::class); }
    public function policy(): HasOne { return $this->hasOne(RoomPolicy::class); }
    public function reservations(): HasMany { return $this->hasMany(Reservation::class); }
    public function classSchedules(): HasMany { return $this->hasMany(ClassSchedule::class); }
    public function closures(): HasMany { return $this->hasMany(RoomClosure::class); }
    public function facilities(): HasMany { return $this->hasMany(Facility::class); }
    public function reports(): HasMany { return $this->hasMany(FacilityReport::class); }
}
