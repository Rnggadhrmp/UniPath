<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    public const LEGACY_NAVIGATION_CODE = 'SIM-BLD-A';
    public const LEGACY_NAVIGATION_PREFIX = 'SIM-';

    public const EXHIBITION_NAVIGATION_CODE = 'PUSAT-PAMERAN';

    use SoftDeletes;

    // Coordinates can be draft data; verification timestamps are intentionally not mass assignable.
    protected $fillable = ['code', 'name', 'description', 'latitude', 'longitude', 'status', 'published_at', 'graph_version', 'operating_hours_json'];
    protected function casts(): array { return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'coordinates_verified_at' => 'datetime', 'published_at' => 'datetime', 'graph_version' => 'integer', 'operating_hours_json' => 'array']; }

    public function hasValidCoordinates(): bool
    {
        if ($this->latitude === null || $this->longitude === null) {
            return false;
        }

        $latitude = (float) $this->latitude;
        $longitude = (float) $this->longitude;

        return is_finite($latitude) && is_finite($longitude)
            && $latitude >= -90 && $latitude <= 90
            && $longitude >= -180 && $longitude <= 180;
    }

    public function hasVerifiedCoordinates(): bool
    {
        return $this->coordinates_verified_at !== null && $this->hasValidCoordinates();
    }

    public function isLegacyNavigationArchive(): bool
    {
        return str_starts_with(strtoupper($this->code), self::LEGACY_NAVIGATION_PREFIX);
    }

    public function isNavigationSimulation(): bool
    {
        return $this->isLegacyNavigationArchive()
            || strtoupper($this->code) === self::EXHIBITION_NAVIGATION_CODE;
    }

    public function isPubliclyNavigable(): bool
    {
        return $this->status === 'published'
            && $this->published_at !== null
            && ! $this->isLegacyNavigationArchive()
            && $this->hasVerifiedCoordinates();
    }

    public function scopePublicNavigationReady(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->whereNotNull('published_at')
            ->whereRaw('UPPER(code) NOT LIKE ?', [self::LEGACY_NAVIGATION_PREFIX.'%'])
            ->whereNotNull('latitude')->whereBetween('latitude', [-90, 90])
            ->whereNotNull('longitude')->whereBetween('longitude', [-180, 180])
            ->whereNotNull('coordinates_verified_at');
    }

    public function floors(): HasMany { return $this->hasMany(Floor::class); }
}
