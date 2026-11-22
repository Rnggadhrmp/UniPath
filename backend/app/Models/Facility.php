<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    use SoftDeletes;
    protected $fillable = ['room_id', 'node_id', 'code', 'name', 'facility_type', 'tracking_mode', 'quantity', 'condition_status', 'is_active'];
    protected function casts(): array { return ['quantity' => 'integer', 'is_active' => 'boolean']; }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function node(): BelongsTo { return $this->belongsTo(NavigationNode::class); }
    public function reports(): HasMany { return $this->hasMany(FacilityReport::class); }
}
