<?php

namespace App\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

final class StudentLostFoundReportController
{
    private const FIELDS = ['id', 'public_id', 'item_type', 'category', 'title', 'status', 'incident_date', 'created_at'];

    public function index(Request $request): Response
    {
        try {
            $items = $request->user('student')->lostFoundItems()
                ->latest('created_at')
                ->orderByDesc('id')
                ->withPhotoVisibility()
                ->simplePaginate(8);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('portal.lost-found.mine-unavailable', ['serviceUnavailable' => true], 503);
        }

        return response()->view('portal.lost-found.mine', compact('items'));
    }

    public function show(Request $request, string $publicId): Response
    {
        $item = null;
        if (Str::isUuid($publicId)) {
            try {
                $item = $request->user('student')->lostFoundItems()->where('public_id', $publicId)
                    ->first([...self::FIELDS, 'description', 'location_description', 'updated_at',
                        ...(\App\Services\LostFoundMedia::enabled() ? ['item_media'] : []),
                    ]);
            } catch (QueryException $exception) {
                report($exception);

                return response()->view('portal.lost-found.mine-unavailable', ['serviceUnavailable' => true], 503);
            }
        }

        if ($item === null) {
            return response()->view('portal.lost-found.mine-unavailable', [], 404);
        }

        return response()->view('portal.lost-found.mine-show', compact('item'));
    }
}
