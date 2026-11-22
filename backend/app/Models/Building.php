<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Building extends Model
{
    use SoftDeletes;
    protected $fillable = ['code', 'name', 'description', 'latitude', 'longitude', 'status', 'published_at', 'graph_version', 'operating_hours_json'];
    protected function casts(): array { return ['latitude' => 'decimal:7', 'longitude' => 'decimal:7', 'published_at' => 'datetime', 'graph_version' => 'integer', 'operating_hours_json' => 'array']; }
    public function floors(): HasMany { return $this->hasMany(Floor::class); }
}
