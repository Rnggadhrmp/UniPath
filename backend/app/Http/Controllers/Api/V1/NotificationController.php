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
        $item = $this->own($request)->where('id', $id);
        abort_unless($item->exists(), 404, 'Notifikasi tidak ditemukan.');
        $item->whereNull('read_at')->update([
            'read_at' => NotificationTimestamp::utcNowExpression(DB::connection()->getDriverName()),
        ]);

        return response()->json(['success' => true, 'message' => 'Notifikasi ditandai sudah dibaca.']);
    }

    public function readAll(Request $request): JsonResponse
    {
        $this->own($request)->whereNull('read_at')->update([
            'read_at' => NotificationTimestamp::utcNowExpression(DB::connection()->getDriverName()),
        ]);

        return response()->json(['success' => true, 'message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
