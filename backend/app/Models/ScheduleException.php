<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleException extends Model
{

    protected $fillable = ['class_schedule_id', 'occurrence_date', 'action', 'replacement_date', 'replacement_start_time', 'replacement_end_time', 'replacement_room_id', 'reason'];
    protected function casts(): array { return ['occurrence_date' => 'date', 'replacement_date' => 'date']; }
    public function classSchedule(): BelongsTo { return $this->belongsTo(ClassSchedule::class); }
    public function replacementRoom(): BelongsTo { return $this->belongsTo(Room::class, 'replacement_room_id'); }
}
