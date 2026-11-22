<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSchedule extends Model
{

    protected $fillable = ['academic_period_id', 'subject_id', 'class_id', 'lecturer_profile_id', 'room_id', 'day_of_week', 'start_time', 'end_time', 'is_active'];
    protected function casts(): array { return ['day_of_week' => 'integer', 'is_active' => 'boolean']; }
    public function academicPeriod(): BelongsTo { return $this->belongsTo(AcademicPeriod::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function campusClass(): BelongsTo { return $this->belongsTo(CampusClass::class, 'class_id'); }
    public function lecturerProfile(): BelongsTo { return $this->belongsTo(LecturerProfile::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function exceptions(): HasMany { return $this->hasMany(ScheduleException::class); }
}
