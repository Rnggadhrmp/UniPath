<?php

namespace Tests\Unit;

use App\Support\NotificationTimestamp;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NotificationTimestampTest extends TestCase
{
    public function test_sqlite_notification_timestamp_projection_is_explicit_utc_iso8601(): void
    {
        $connection = DB::connection();
        self::assertSame('sqlite', $connection->getDriverName());

        $connection->statement('CREATE TEMPORARY TABLE notification_time_fixture (created_at TEXT, read_at TEXT NULL)');
        $connection->table('notification_time_fixture')->insert([
            'created_at' => '2026-12-02 18:30:00',
            'read_at' => null,
        ]);

        $row = $connection->table('notification_time_fixture')
            ->select(NotificationTimestamp::utcProjection('created_at', 'sqlite'))
            ->addSelect(NotificationTimestamp::utcProjection('read_at', 'sqlite'))
            ->first();

        self::assertSame('2026-12-02T18:30:00.000Z', $row->created_at);
        self::assertNull($row->read_at);
    }

    public function test_mysql_projection_converts_session_timestamp_to_explicit_utc(): void
    {
        $createdAt = NotificationTimestamp::utcProjection('created_at', 'mysql')->getValue(DB::connection()->getQueryGrammar());
        $readAt = NotificationTimestamp::utcProjection('read_at', 'mysql')->getValue(DB::connection()->getQueryGrammar());
        $write = NotificationTimestamp::utcNowExpression('mysql')->getValue(DB::connection()->getQueryGrammar());

        self::assertSame("DATE_FORMAT(CONVERT_TZ(`created_at`, @@session.time_zone, '+00:00'), '%Y-%m-%dT%H:%i:%sZ') AS `created_at`", $createdAt);
        self::assertSame("DATE_FORMAT(CONVERT_TZ(`read_at`, @@session.time_zone, '+00:00'), '%Y-%m-%dT%H:%i:%sZ') AS `read_at`", $readAt);
        self::assertSame("CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', @@session.time_zone)", $write);
    }
}
