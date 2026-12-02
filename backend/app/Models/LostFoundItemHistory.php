<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LostFoundItemHistory extends Model
{
    public $timestamps = false;

    protected $fillable = ['lost_found_item_id', 'actor_user_id', 'from_status', 'to_status', 'note', 'changed_at'];

    protected function casts(): array { return ['changed_at' => 'immutable_datetime']; }

    public function item(): BelongsTo { return $this->belongsTo(LostFoundItem::class, 'lost_found_item_id'); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_user_id'); }
}
