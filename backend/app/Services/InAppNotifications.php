<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

final class InAppNotifications
{
    public static function title(string $type, string $status): ?string
    {
        return match ("$type:$status") {
            'report:verified' => 'Laporan diverifikasi',
            'report:in_repair' => 'Laporan sedang ditangani',
            'report:completed' => 'Laporan selesai',
            'report:rejected' => 'Laporan ditolak',
            'reservation:reviewing' => 'Reservasi ditinjau',
            'reservation:confirmed' => 'Reservasi disetujui',
            'reservation:rejected' => 'Reservasi ditolak',
            'reservation:cancelled' => 'Reservasi dibatalkan',
            default => null,
        };
    }

    public static function record(int $owner, string $type, string $resource, int $transition, string $status): void
    {
        $title = self::title($type, $status);
        if ($title === null) {
            return;
        }

        // The caller holds the workflow lock and writes this row in the same transaction.
        DB::table('in_app_notifications')->upsert([[
            'user_id' => $owner,
            'resource_type' => $type,
            'resource_id' => $resource,
            'transition_id' => $transition,
            'status' => $status,
            'title' => $title,
            'message' => $type === 'report' ? 'Buka laporan untuk melihat tindak lanjut.' : 'Buka reservasi untuk melihat rincian pengajuan.',
            'created_at' => now('UTC'),
        ]], ['resource_type', 'transition_id'], ['transition_id']);
    }
}
