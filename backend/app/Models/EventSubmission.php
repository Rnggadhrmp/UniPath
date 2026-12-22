<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventSubmission extends Model
{
    protected $guarded = ['id'];

    protected $hidden = ['contact_name', 'contact_value', 'poster_path', 'payload_hash', 'fingerprint'];

    protected $casts = ['reviewed_at' => 'immutable_datetime', 'contact_name' => 'encrypted', 'contact_value' => 'encrypted', 'starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'opens_at' => 'immutable_datetime', 'closes_at' => 'immutable_datetime', 'allow_cancel' => 'boolean'];

    public const LABEL = ['pending' => 'Menunggu Verifikasi', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'];

    public const MODES = ['internal' => 'Melalui UniPath · Gratis', 'external' => 'Situs penyelenggara', 'info' => 'Informasi saja'];

    public function student()
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function controls(User $actor): bool
    {
        return $actor->role === 'student' && $actor->is_active && ! $actor->trashed() && $actor->id === $this->student_id && $this->status === 'approved' && $this->event?->status === 'published' && $this->event->ends_at->addDays(30)->isFuture();
    }
}
