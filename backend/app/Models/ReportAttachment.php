<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;


class ReportAttachment extends Model
{

    protected $fillable = ['facility_report_id', 'uploaded_by_user_id', 'attachment_type', 'storage_path', 'original_name', 'mime_type', 'size_bytes'];
    public const UPDATED_AT = null;
    protected function casts(): array { return ['size_bytes' => 'integer']; }
    public function facilityReport(): BelongsTo { return $this->belongsTo(FacilityReport::class); }
    public function uploader(): BelongsTo { return $this->belongsTo(User::class, 'uploaded_by_user_id'); }
}
