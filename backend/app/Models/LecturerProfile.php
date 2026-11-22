<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class LecturerProfile extends Model
{

    protected $fillable = ['user_id', 'study_program_id'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function studyProgram(): BelongsTo { return $this->belongsTo(StudyProgram::class); }
    public function classSchedules(): HasMany { return $this->hasMany(ClassSchedule::class); }
    public function reservations(): HasMany { return $this->hasMany(Reservation::class); }
}
