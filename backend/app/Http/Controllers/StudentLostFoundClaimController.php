<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class StudentLostFoundClaimController
{
    private const FIELDS = ['id', 'public_id', 'lost_found_item_id', 'status', 'created_at', 'reviewed_at', 'updated_at'];

    public function index(Request $request): Response
    {
        try {
            $claims = $request->user('student')->lostFoundClaims()
                ->with(['item' => fn ($item) => $item->publiclyAvailable()->select('id', 'public_id', 'title')])
                ->latest('created_at')
                ->orderByDesc('id')
                ->simplePaginate(8, self::FIELDS);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('portal.lost-found.claims-unavailable', ['serviceUnavailable' => true], 503);
        }

        return response()->view('portal.lost-found.claims', compact('claims'));
    }

    public function show(Request $request, string $publicId): Response
    {
        $claim = null;
        if (Str::isUuid($publicId)) {
            try {
                $claim = $request->user('student')->lostFoundClaims()
                    ->with(['item' => fn ($item) => $item->publiclyAvailable()->select('id', 'public_id', 'title')])
                    ->where('public_id', $publicId)
                    ->first(self::FIELDS);
            } catch (QueryException $exception) {
                report($exception);

                return response()->view('portal.lost-found.claims-unavailable', ['serviceUnavailable' => true], 503);
            }
        }

        if ($claim === null) {
            return response()->view('portal.lost-found.claims-unavailable', [], 404);
        }

        return response()->view('portal.lost-found.claims-show', compact('claim'));
    }
}
