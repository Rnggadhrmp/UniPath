<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CampusClass extends Model
{
    use SoftDeletes;
    protected $table = 'classes';
    protected $fillable = ['study_program_id', 'code', 'name'];
    public function studyProgram(): BelongsTo { return $this->belongsTo(StudyProgram::class); }
    public function studentProfiles(): HasMany { return $this->hasMany(StudentProfile::class, 'class_id'); }
    public function classSchedules(): HasMany { return $this->hasMany(ClassSchedule::class, 'class_id'); }
    public function reservations(): HasMany { return $this->hasMany(Reservation::class, 'class_id'); }
}
