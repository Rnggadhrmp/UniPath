<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Floor extends Model
{
    use SoftDeletes;
    protected $fillable = ['building_id', 'floor_number', 'label', 'floorplan_path', 'width_m', 'height_m', 'is_active'];
    protected function casts(): array { return ['floor_number' => 'integer', 'width_m' => 'decimal:3', 'height_m' => 'decimal:3', 'is_active' => 'boolean']; }
    public function building(): BelongsTo { return $this->belongsTo(Building::class); }
    public function rooms(): HasMany { return $this->hasMany(Room::class); }
    public function navigationNodes(): HasMany { return $this->hasMany(NavigationNode::class); }
}
