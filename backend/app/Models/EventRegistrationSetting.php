<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class EventRegistrationSetting extends Model
{
    protected $primaryKey = 'event_id';

    public $incrementing = false;

    protected $guarded = [];

    protected $casts = ['opens_at' => 'immutable_datetime', 'closes_at' => 'immutable_datetime', 'allow_cancel' => 'boolean', 'cancelled_at' => 'immutable_datetime'];

    public static function enabled(): bool
    {
        return Schema::hasTable('event_registration_settings') && Schema::hasTable('event_activity_log');
    }

    public function windowOpen(): bool
    {
        return $this->mode === 'internal' && ! $this->cancelled_at && now()->gte($this->opens_at) && now()->lt($this->closes_at);
    }

    public function active()
    {
        return EventRegistration::where('event_id', $this->event_id)->where('status', 'registered');
    }

    public function summary(): array
    {
        if ($this->mode !== 'internal') {
            return ['mode' => $this->mode, 'external_url' => $this->external_url];
        }
        $count = $this->active()->count();

        return ['mode' => 'internal', 'quota' => $this->quota, 'remaining' => max(0, $this->quota - $count), 'opens_at' => $this->opens_at->toIso8601String(), 'closes_at' => $this->closes_at->toIso8601String(), 'allow_cancel' => $this->allow_cancel, 'state' => $this->cancelled_at ? 'cancelled' : (now()->lt($this->opens_at) ? 'early' : (! $this->windowOpen() ? 'closed' : ($count >= $this->quota ? 'full' : 'open')))];
    }
}
