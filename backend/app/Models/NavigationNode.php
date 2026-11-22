<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NavigationNode extends Model
{
    use SoftDeletes;
    protected $fillable = ['floor_id', 'room_id', 'code', 'name', 'node_type', 'x_normalized', 'y_normalized', 'is_active'];
    protected function casts(): array { return ['x_normalized' => 'decimal:6', 'y_normalized' => 'decimal:6', 'is_active' => 'boolean']; }
    public function floor(): BelongsTo { return $this->belongsTo(Floor::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function outgoingEdges(): HasMany { return $this->hasMany(NavigationEdge::class, 'source_node_id'); }
    public function incomingEdges(): HasMany { return $this->hasMany(NavigationEdge::class, 'target_node_id'); }
    public function qrCheckpoints(): HasMany { return $this->hasMany(QrCheckpoint::class, 'node_id'); }
    public function facilities(): HasMany { return $this->hasMany(Facility::class, 'node_id'); }
    public function reports(): HasMany { return $this->hasMany(FacilityReport::class, 'node_id'); }
}
