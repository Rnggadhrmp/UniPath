<?php

namespace App\Http\Controllers;

use App\Services\InAppNotifications;
use App\Services\StudentNotificationDestinations;
use App\Support\NotificationTimestamp;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Pagination\Cursor;
use InvalidArgumentException;

final class StudentNotificationController
{
    private const CATEGORIES = [
        'report' => 'Laporan fasilitas',
        'reservation' => 'Reservasi ruangan',
        'lost_found_item' => 'Laporan barang',
        'lost_found_claim' => 'Klaim barang',
        'lf_claim_owner' => 'Laporan barang temuan',
    ];

    public function __invoke(Request $request, StudentNotificationDestinations $destinations): Response
    {
        try {
            $cursor = $this->cursor($request->query->has('cursor') ? ($request->query('cursor') ?? '') : null);
        } catch (InvalidArgumentException) {
            return response()->view('portal.notifications.index', ['error' => 'Halaman notifikasi tidak valid.'], 422);
        }

        $student = $request->user('web');
        $query = InAppNotifications::forRecipient($student->id);

        try {
            $notificationUnreadCount = (clone $query)->whereNull('read_at')->count();
            $page = $query->select('id', 'resource_type', 'resource_id', 'status')
                ->selectRaw('CASE WHEN read_at IS NULL THEN 1 ELSE 0 END AS unread')
                ->addSelect(NotificationTimestamp::utcProjection('created_at', $query->getConnection()->getDriverName()))
                ->orderByDesc('id')->cursorPaginate(20, cursor: $cursor);
        } catch (QueryException $exception) {
            report($exception);

            return response()->view('portal.notifications.index', [
                'error' => 'Notifikasi belum bisa dimuat. Silakan coba lagi.',
                'notificationUnreadCount' => null,
            ], 503);
        }

        $links = $destinations->resolve($student, $page->getCollection());
        $notifications = $page->getCollection()->map(function (object $row) use ($links): array {
            $title = InAppNotifications::title($row->resource_type, $row->status);

            return [
                'title' => $title ?? 'Pembaruan UniPath',
                'message' => $title === null ? 'Ada pembaruan untuk akun Anda.' : InAppNotifications::message($row->resource_type),
                'category' => self::CATEGORIES[$row->resource_type] ?? null,
                'unread' => (bool) $row->unread,
                'date' => $this->date($row->created_at),
                'url' => $links[$row->id] ?? null,
            ];
        });

        return response()->view('portal.notifications.index', [
            'notifications' => $notifications,
            'notificationUnreadCount' => $notificationUnreadCount,
            'previousUrl' => $page->previousPageUrl(),
            'nextUrl' => $page->nextPageUrl(),
            'onFirstPage' => $cursor === null,
        ]);
    }

    private function cursor(mixed $encoded): ?Cursor
    {
        if ($encoded === null) {
            return null;
        }

        if (! is_string($encoded) || strlen($encoded) > 128 || ! preg_match('/\A[A-Za-z0-9_-]+\z/', $encoded)) {
            throw new InvalidArgumentException;
        }

        $cursor = Cursor::fromEncoded($encoded);
        $parameters = $cursor?->toArray() ?? [];
        $id = $parameters['id'] ?? null;
        if (count($parameters) !== 2 || ! is_bool($parameters['_pointsToNextItems'] ?? null)
            || (! is_int($id) && ! is_string($id))
            || ! preg_match('/\A[1-9][0-9]{0,19}\z/', (string) $id)
            || (strlen((string) $id) === 20 && strcmp((string) $id, '18446744073709551615') > 0)) {
            throw new InvalidArgumentException;
        }

        return $cursor;
    }

    private function date(?string $projected): ?CarbonImmutable
    {
        if ($projected === null || ! preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{1,6})?Z\z/', $projected)) {
            return null;
        }

        try {
            $date = CarbonImmutable::parse($projected);

            return $date->format('Y-m-d\TH:i:s') === substr($projected, 0, 19)
                ? $date->setTimezone('Asia/Jakarta')->locale('id')
                : null;
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
