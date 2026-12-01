<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;


class FacilityReport extends Model
{

    protected $fillable = ['public_id', 'reporter_user_id', 'building_id', 'floor_id', 'room_id', 'node_id', 'facility_id', 'report_category_id', 'location_detail', 'title', 'description', 'status', 'urgency', 'rejection_reason', 'resolution_note', 'verified_by_user_id', 'resolved_at'];
    protected function casts(): array { return ['resolved_at' => 'datetime']; }
    public function reporter(): BelongsTo { return $this->belongsTo(User::class, 'reporter_user_id'); }
    public function building(): BelongsTo { return $this->belongsTo(Building::class); }
    public function floor(): BelongsTo { return $this->belongsTo(Floor::class); }
    public function room(): BelongsTo { return $this->belongsTo(Room::class); }
    public function node(): BelongsTo { return $this->belongsTo(NavigationNode::class); }
    public function facility(): BelongsTo { return $this->belongsTo(Facility::class); }
    public function category(): BelongsTo { return $this->belongsTo(ReportCategory::class, 'report_category_id'); }
    public function verifier(): BelongsTo { return $this->belongsTo(User::class, 'verified_by_user_id'); }
    public function attachments(): HasMany { return $this->hasMany(ReportAttachment::class); }
    public function statusHistories(): HasMany { return $this->hasMany(ReportStatusHistory::class); }
    public function closures(): HasMany { return $this->hasMany(RoomClosure::class); }
}
