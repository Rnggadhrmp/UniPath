<?php

namespace App\Http\Controllers;

use App\Services\ClassroomFinder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class StudentReservationController
{
    private const SUMMARY_FIELDS = ['id', 'room_id', 'starts_at', 'ends_at', 'status'];

    public function index(Request $request): Response
    {
        try {
            $reservations = $this->ownReservations($request)
                ->latest('starts_at')
                ->orderByDesc('id')
                ->simplePaginate(8, self::SUMMARY_FIELDS);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('portal.reservations.unavailable', ['serviceUnavailable' => true], 503);
        }

        return response()->view('portal.reservations.index', compact('reservations'));
    }

    public function show(Request $request, string $reference): Response
    {
        $id = filter_var($reference, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || (string) $id !== $reference) {
            return response()->view('portal.reservations.unavailable', [], 404);
        }

        try {
            $reservation = $this->ownReservations($request)->whereKey($id)
                ->first([...self::SUMMARY_FIELDS, 'purpose', 'created_at', 'updated_at']);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('portal.reservations.unavailable', ['serviceUnavailable' => true], 503);
        }

        if ($reservation === null) {
            return response()->view('portal.reservations.unavailable', [], 404);
        }

        return response()->view('portal.reservations.show', compact('reservation'));
    }

    private function ownReservations(Request $request): HasMany
    {
        // Use the student portal's public classroom scope for location names.
        return $request->user('student')->reservations()->with([
            'room' => fn (BelongsTo $room) => $room->select('id', 'floor_id', 'name', 'code')
                ->whereIn('rooms.id', ClassroomFinder::eligible()->select('rooms.id')->toBase()),
            'room.floor' => fn (BelongsTo $floor) => $floor->where('is_active', true)->select('id', 'building_id'),
            'room.floor.building' => fn (BelongsTo $building) => $building->publicNavigationReady()->select('id', 'name', 'code'),
        ]);
    }
}
