<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class StudentNotificationDestinations
{
    private const DESTINATIONS = [
        'event_submission' => ['agenda.submission', 'eventSubmissions', 'public_id'],
        'event_reg' => ['agenda.registration', 'eventRegistrations', 'public_id'],
        'report' => ['portal.reports.show', 'facilityReports', 'public_id'],
        'reservation' => ['portal.reservations.show', 'reservations', 'id'],
        'lost_found_item' => ['portal.lost-found.mine.show', 'lostFoundItems', 'public_id'],
        'lost_found_claim' => ['portal.lost-found.claims.show', 'lostFoundClaims', 'public_id'],
    ];

    /** @return array<int|string, string> */
    public function resolve(User $student, Collection $notifications): array
    {
        $groups = [];
        foreach ($notifications as $notification) {
            $type = $notification->resource_type === 'lf_claim_owner' ? 'lost_found_item' : $notification->resource_type;
            if (! isset(self::DESTINATIONS[$type]) || InAppNotifications::title($notification->resource_type, $notification->status) === null) {
                continue;
            }

            $reference = (string) $notification->resource_id;
            if ($type === 'reservation') {
                $id = filter_var($reference, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                if ($id === false || (string) $id !== $reference) {
                    continue;
                }
            } elseif (! Str::isUuid($reference)) {
                continue;
            }

            $groups[$type][$notification->id] = $reference;
        }

        $links = [];
        foreach ($groups as $type => $references) {
            [$route, $relation, $column] = self::DESTINATIONS[$type];
            try {
                $owned = $student->{$relation}()->whereIn($column, array_values(array_unique($references)))
                    ->pluck($column)->mapWithKeys(fn ($reference) => [strtolower((string) $reference) => $reference]);
            } catch (QueryException $exception) {
                report($exception);

                continue;
            }

            foreach ($references as $id => $reference) {
                $canonical = $owned->get(strtolower($reference));
                if ($canonical !== null) {
                    $links[$id] = route($route, [$canonical]);
                }
            }
        }

        return $links;
    }
}
