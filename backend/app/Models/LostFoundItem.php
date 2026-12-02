<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LostFoundItem extends Model
{
    public const TYPES = ['lost' => 'Barang hilang', 'found' => 'Barang temuan'];

    public const CATEGORIES = [
        'electronics' => 'Elektronik',
        'documents' => 'Dokumen',
        'bags' => 'Tas',
        'clothing' => 'Pakaian',
        'keys' => 'Kunci',
        'accessories' => 'Aksesori',
        'other' => 'Lainnya',
    ];

    public const STATUSES = [
        'submitted' => 'Diajukan',
        'published' => 'Dipublikasikan',
        'rejected' => 'Ditolak',
        'resolved' => 'Dikonfirmasi telah diserahkan',
        'archived' => 'Diarsipkan',
    ];

    protected $fillable = [
        'public_id', 'reporter_user_id', 'item_type', 'category', 'title', 'description',
        'location_description', 'incident_date', 'status', 'photo_path', 'photo_mime_type',
        'reviewed_by_user_id', 'reviewed_at', 'rejection_reason', 'resolution_note', 'resolved_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (LostFoundItem $item): void {
            $item->public_id ??= (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return [
            'incident_date' => 'immutable_date',
            'reviewed_at' => 'immutable_datetime',
            'resolved_at' => 'immutable_datetime',
        ];
    }

    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_user_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by_user_id'); }
    public function histories(): HasMany { return $this->hasMany(LostFoundItemHistory::class); }
    public function claims(): HasMany { return $this->hasMany(LostFoundClaim::class); }

    public function scopePubliclyAvailable(Builder $query): void
    {
        $query->where('status', 'published')->whereDoesntHave('claims', fn (Builder $claims) => $claims->where('status', 'approved'));
    }
}
