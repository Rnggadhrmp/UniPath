<?php

namespace App\Http\Middleware;

use App\Models\EventRegistrationSetting;
use Closure;
use Illuminate\Http\Request;

class RequireEventManagement
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(EventRegistrationSetting::enabled(), 503, 'Pendaftaran agenda belum diaktifkan.');

        return $next($request);
    }
}
