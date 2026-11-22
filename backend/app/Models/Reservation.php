<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class Reservation extends Model
{

    protected $fillable = ['user_id', 'room_id', 'purpose', 'subject_id', 'class_id', 'lecturer_profile_id', 'participant_count', 'starts_at', 'ends_at', 'status', 'cancelled_at', 'cancelled_by_user_id', 'cancellation_reason'];
    protected function casts(): array { return ['participant_count' => 'integer', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'cancelled_at' => 'datetime']; }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function subject(): BelongsTo { return $this->belongsTo(Subject::class); }
    public function campusClass(): BelongsTo { return $this->belongsTo(CampusClass::class, 'class_id'); }
    public function lecturerProfile(): BelongsTo { return $this->belongsTo(LecturerProfile::class); }
    public function cancelledBy(): BelongsTo { return $this->belongsTo(User::class, 'cancelled_by_user_id'); }
}
