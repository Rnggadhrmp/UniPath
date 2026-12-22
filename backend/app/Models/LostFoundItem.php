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

    protected $hidden = ['item_media', 'photo_path'];

    public function gallery(bool $approvedOnly = true): array
    {
        $images = array_values(array_filter($this->item_media['images'] ?? [],
            fn ($image) => ! isset($image['removed_at']) && (! $approvedOnly || isset($image['approved_at']))));
        if ($approvedOnly && isset($this->item_media['main'])) {
            $main = array_search($this->item_media['main'], array_column($images, 'id'), true);
            if ($main !== false && $main > 0) {
                $first = array_splice($images, $main, 1);
                array_unshift($images, $first[0]);
            }
        }

        return $images;
    }

    public function photoRevision(): string
    {
        return hash('sha256', $this->public_id.'|'.json_encode($this->item_media, JSON_THROW_ON_ERROR));
    }

    public function visibleGallery(): array
    {
        if ($this->status !== 'published' || ! $this->gallery()) {
            return [];
        }

        $blocked = $this->photo_blocked ?? $this->claims()->where('status', 'approved')->exists();

        return $blocked ? [] : $this->gallery();
    }

    public function scopeWithPhotoVisibility(Builder $query): void
    {
        $query->withExists(['claims as photo_blocked' => fn ($q) => $q->where('status', 'approved')]);
    }

    public function ownerPhotoStatus(): ?string
    {
        $total = count($this->gallery(false));
        if (! $total) {
            return empty($this->item_media['images']) ? null : 'Foto telah dihapus oleh Admin.';
        }
        if ($this->status === 'submitted') {
            return "$total foto menunggu peninjauan Admin. Foto belum terlihat oleh publik.";
        }
        $approved = count($this->gallery());

        return $approved
            ? "$approved dari $total foto disetujui. Foto hanya tampil selama laporan tersedia untuk publik."
            : 'Foto tidak dipublikasikan. Foto tetap privat.';
    }

    protected function casts(): array
    {
        return ['item_media' => 'array',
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
