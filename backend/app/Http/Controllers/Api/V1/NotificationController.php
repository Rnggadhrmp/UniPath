<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\InAppNotifications;
use App\Support\NotificationTimestamp;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class NotificationController
{
    private function own(Request $request): Builder
    {
        return InAppNotifications::forRecipient($request->user()->id);
    }

    public function index(Request $request): JsonResponse
    {
        $query = $this->own($request)->select([
            'id', 'resource_type', 'resource_id', 'status', 'title', 'message',
        ])->addSelect([
            NotificationTimestamp::utcProjection('created_at', DB::connection()->getDriverName()),
            NotificationTimestamp::utcProjection('read_at', DB::connection()->getDriverName()),
        ])->orderByDesc('id');
        $items = $query->cursorPaginate(20);

        return response()->json(['success' => true, 'data' => $items->items(),
            'meta' => ['next_cursor' => $items->nextCursor()?->encode()]]);
    }

    public function unread(Request $request): JsonResponse
    {
        return response()->json(['success' => true, 'data' => ['unread_count' => $this->own($request)->whereNull('read_at')->count()]]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        abort_unless(InAppNotifications::markRead($request->user()->id, $id), 404, 'Notifikasi tidak ditemukan.');

        return response()->json(['success' => true, 'message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function readAll(Request $request): JsonResponse
    {
        InAppNotifications::markAllRead($request->user()->id);

        return response()->json(['success' => true, 'message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
