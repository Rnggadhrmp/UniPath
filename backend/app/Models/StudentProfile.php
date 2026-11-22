<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class StudentProfile extends Model
{

    protected $fillable = ['user_id', 'study_program_id', 'class_id'];
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function studyProgram(): BelongsTo { return $this->belongsTo(StudyProgram::class); }
    public function campusClass(): BelongsTo { return $this->belongsTo(CampusClass::class, 'class_id'); }
}
