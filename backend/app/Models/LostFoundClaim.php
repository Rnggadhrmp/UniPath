<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class LostFoundClaim extends Model
{
    public const STATUSES = ['pending' => 'Menunggu tinjauan', 'approved' => 'Disetujui', 'rejected' => 'Ditolak', 'returned' => 'Barang telah diserahkan'];

    protected $fillable = [
        'public_id', 'lost_found_item_id', 'claimant_user_id', 'evidence_description',
        'evidence_photo_path', 'evidence_photo_mime_type', 'status', 'reviewed_by_user_id', 'reviewed_at', 'rejection_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (LostFoundClaim $claim): void {
            $claim->public_id ??= (string) Str::uuid();
        });
    }

    protected function casts(): array { return ['reviewed_at' => 'immutable_datetime']; }

    public function item(): BelongsTo { return $this->belongsTo(LostFoundItem::class, 'lost_found_item_id'); }
    public function claimant(): BelongsTo { return $this->belongsTo(User::class, 'claimant_user_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by_user_id'); }
    public function histories(): HasMany { return $this->hasMany(LostFoundClaimHistory::class); }
}
