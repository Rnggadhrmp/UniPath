<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ReportCategory extends Model
{

    protected $fillable = ['code', 'name', 'is_active'];
    protected function casts(): array { return ['is_active' => 'boolean']; }
    public function reports(): HasMany { return $this->hasMany(FacilityReport::class, 'report_category_id'); }
}
