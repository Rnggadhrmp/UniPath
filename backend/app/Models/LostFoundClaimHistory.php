<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LostFoundClaimHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['lost_found_claim_id', 'actor_user_id', 'from_status', 'to_status', 'note', 'changed_at'];

    protected function casts(): array { return ['changed_at' => 'immutable_datetime']; }

    public function claim(): BelongsTo { return $this->belongsTo(LostFoundClaim::class, 'lost_found_claim_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_user_id'); }
}
