<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class ReportStatusHistory extends Model
{

    protected $fillable = ['facility_report_id', 'actor_user_id', 'from_status', 'to_status', 'note', 'changed_at'];
    public $timestamps = false;
    protected function casts(): array { return ['changed_at' => 'datetime']; }
    public function facilityReport(): BelongsTo { return $this->belongsTo(FacilityReport::class); }
    public function actor(): BelongsTo { return $this->belongsTo(User::class, 'actor_user_id'); }
}
