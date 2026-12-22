<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Event extends Model
{
    public const TIMEZONE = 'Asia/Jakarta';

    public const STATUSES = ['draft' => 'Draf', 'published' => 'Terbit'];

    protected $fillable = [
        'title', 'description', 'category', 'organizer', 'starts_at', 'ends_at',
        'location', 'building_id', 'poster_path', 'information_url', 'status',
    ];

    protected static function booted(): void
    {
        static::creating(function (Event $event): void {
            $event->public_id = (string) Str::uuid();
        });
    }

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime'];
    }

    public function registrationDetails(): array
    {
        if (! EventRegistrationSetting::enabled()) {
            return [];
        }
        $rules = EventRegistrationSetting::find($this->id);

        return $rules ? ['registration' => $rules->summary()] : [];
    }

    public function building(): BelongsTo
    {
        return $this->belongsTo(Building::class);
    }

    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', 'published');
    }
}
