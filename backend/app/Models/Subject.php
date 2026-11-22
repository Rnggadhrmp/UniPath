<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    use SoftDeletes;
    protected $fillable = ['code', 'name', 'study_program_id'];
    public function studyProgram(): BelongsTo { return $this->belongsTo(StudyProgram::class); }
    public function classSchedules(): HasMany { return $this->hasMany(ClassSchedule::class); }
    public function reservations(): HasMany { return $this->hasMany(Reservation::class); }
}
