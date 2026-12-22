<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = ['role', 'login_id', 'name', 'password', 'email', 'phone', 'avatar_path', 'is_active'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function studentProfile(): HasOne { return $this->hasOne(StudentProfile::class); }
    public function lecturerProfile(): HasOne { return $this->hasOne(LecturerProfile::class); }
    public function reservations(): HasMany { return $this->hasMany(Reservation::class); }
    public function cancelledReservations(): HasMany { return $this->hasMany(Reservation::class, 'cancelled_by_user_id'); }
    public function facilityReports(): HasMany { return $this->hasMany(FacilityReport::class, 'reporter_user_id'); }
    public function verifiedReports(): HasMany { return $this->hasMany(FacilityReport::class, 'verified_by_user_id'); }
    public function createdClosures(): HasMany { return $this->hasMany(RoomClosure::class, 'created_by_user_id'); }
    public function uploadedReportAttachments(): HasMany { return $this->hasMany(ReportAttachment::class, 'uploaded_by_user_id'); }
    public function reportStatusChanges(): HasMany { return $this->hasMany(ReportStatusHistory::class, 'actor_user_id'); }
    public function eventSubmissions(): HasMany { return $this->hasMany(EventSubmission::class, 'student_id'); }
    public function eventRegistrations(): HasMany { return $this->hasMany(EventRegistration::class, 'student_id'); }
    public function lostFoundItems(): HasMany { return $this->hasMany(LostFoundItem::class, 'reporter_user_id'); }
    public function lostFoundClaims(): HasMany { return $this->hasMany(LostFoundClaim::class, 'claimant_user_id'); }
}
