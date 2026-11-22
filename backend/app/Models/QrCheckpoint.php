<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrCheckpoint extends Model
{

    protected $fillable = ['node_id', 'code_hash', 'label', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function node(): BelongsTo { return $this->belongsTo(NavigationNode::class); }
}
