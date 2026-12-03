<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class PortalController extends Controller
{
    public function __invoke(Request $request): Response
    {
        try {
            $events = Event::query()->published()
                ->where('ends_at', '>=', now('UTC'))
                ->orderBy('starts_at')->orderBy('id')->limit(4)
                ->get(['title', 'starts_at', 'ends_at', 'location', 'category']);
        } catch (QueryException $exception) {
            report($exception);
            $events = null;
        }

        $user = $request->user('web');

        return response()->view('portal.home', [
            'events' => $events,
            'hasActiveSession' => (bool) $user?->is_active,
            'canAccessAdmin' => $user?->is_active && $user->role === 'admin',
        ])->header('Cache-Control', 'private, no-store');
    }
}
