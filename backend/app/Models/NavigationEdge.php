<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class NavigationEdge extends Model
{

    protected $fillable = ['source_node_id', 'target_node_id', 'distance_meters', 'connection_type', 'is_bidirectional', 'distance_source', 'is_active'];
    protected function casts(): array { return ['distance_meters' => 'decimal:3', 'is_bidirectional' => 'boolean', 'is_active' => 'boolean']; }
    public function sourceNode(): BelongsTo { return $this->belongsTo(NavigationNode::class, 'source_node_id'); }
    public function targetNode(): BelongsTo { return $this->belongsTo(NavigationNode::class, 'target_node_id'); }
}
