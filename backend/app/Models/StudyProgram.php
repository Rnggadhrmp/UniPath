<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyProgram extends Model
{
    use SoftDeletes;
    protected $fillable = ['code', 'name'];
    public function classes(): HasMany { return $this->hasMany(CampusClass::class, 'study_program_id'); }
    public function studentProfiles(): HasMany { return $this->hasMany(StudentProfile::class); }
    public function lecturerProfiles(): HasMany { return $this->hasMany(LecturerProfile::class); }
    public function subjects(): HasMany { return $this->hasMany(Subject::class); }
}
