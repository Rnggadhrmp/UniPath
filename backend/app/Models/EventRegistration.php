<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventRegistration extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['registered_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime'];

    public const LABEL = ['registered' => 'Terdaftar', 'cancelled_by_student' => 'Dibatalkan', 'cancelled_by_event' => 'Kegiatan dibatalkan'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }
}
