<?php

namespace App\Services;

use App\Support\NotificationTimestamp;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class InAppNotifications
{
    public static function forRecipient(int $userId): Builder
    {
        return DB::table('in_app_notifications')->where('user_id', $userId);
    }

    public static function markRead(int $userId, string $id): bool
    {
        $notification = self::forRecipient($userId)->where('id', $id);
        if (! $notification->exists()) {
            return false;
        }

        self::markUnreadQuery($notification);

        return true;
    }

    public static function markAllRead(int $userId): int
    {
        return self::markUnreadQuery(self::forRecipient($userId));
    }

    private static function markUnreadQuery(Builder $query): int
    {
        return $query->whereNull('read_at')->update([
            'read_at' => NotificationTimestamp::utcNowExpression($query->getConnection()->getDriverName()),
        ]);
    }

    public static function message(string $type): string
    {
        return match ($type) {
            'event_submission' => 'Lihat keputusan di riwayat pengajuan agenda.',
            'event_reg' => 'Lihat status terbaru di Event Saya.',
            'report' => 'Buka laporan untuk melihat tindak lanjut.',
            'reservation' => 'Buka reservasi untuk melihat rincian pengajuan.',
            'lost_found_item' => 'Buka Pelaporan Barang Hilang dan Temuan untuk melihat pembaruan.',
            'lost_found_claim' => 'Buka daftar klaim Anda untuk melihat pembaruan.',
            'lf_claim_owner' => 'Buka laporan barang temuan Anda untuk melihat pembaruan.',
            default => 'Buka aplikasi untuk melihat pembaruan.',
        };
    }

    public static function title(string $type, string $status): ?string
    {
        return match ("$type:$status") {
            'event_submission:approved' => 'Pengajuan agenda disetujui',
            'event_submission:rejected' => 'Pengajuan agenda ditolak',
            'event_reg:registered' => 'Pendaftaran kegiatan berhasil',
            'event_reg:cancelled_by_student' => 'Pendaftaran kegiatan dibatalkan',
            'event_reg:cancelled_by_event' => 'Kegiatan dibatalkan',
            'report:verified' => 'Laporan diverifikasi',
            'report:in_repair' => 'Laporan sedang ditangani',
            'report:completed' => 'Laporan selesai',
            'report:rejected' => 'Laporan ditolak',
            'reservation:reviewing' => 'Reservasi ditinjau',
            'reservation:confirmed' => 'Reservasi disetujui',
            'reservation:rejected' => 'Reservasi ditolak',
            'reservation:cancelled' => 'Reservasi dibatalkan',
            'lost_found_item:published' => 'Laporan barang dipublikasikan',
            'lost_found_item:rejected' => 'Laporan barang ditolak',
            'lost_found_item:archived' => 'Laporan barang diarsipkan',
            'lost_found_item:resolved' => 'Serah terima barang dikonfirmasi',
            'lost_found_claim:approved' => 'Klaim barang disetujui',
            'lost_found_claim:rejected' => 'Klaim barang ditolak',
            'lost_found_claim:returned' => 'Serah terima barang dikonfirmasi',
            'lf_claim_owner:claim_pending' => 'Ada klaim untuk barang temuan Anda',
            'lf_claim_owner:claim_approved' => 'Klaim atas barang temuan Anda disetujui',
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
            'message' => self::message($type),
            // Convert the UTC instant to this session's wall time before MySQL
            // TIMESTAMP applies its inverse conversion on storage.
            'created_at' => NotificationTimestamp::utcNowExpression(DB::connection()->getDriverName()),
        ]], ['resource_type', 'transition_id'], ['transition_id']);
    }
}
