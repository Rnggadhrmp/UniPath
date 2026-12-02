<?php

namespace App\Support;

use Illuminate\Database\Query\Expression;
use LogicException;

final class NotificationTimestamp
{
    public static function utcNowExpression(string $driver): Expression
    {
        return match ($driver) {
            'mysql', 'mariadb' => new Expression("CONVERT_TZ(UTC_TIMESTAMP(), '+00:00', @@session.time_zone)"),
            'sqlite' => new Expression("strftime('%Y-%m-%d %H:%M:%f', 'now')"),
            default => throw new LogicException("Driver database not supported for notification timestamps: {$driver}"),
        };
    }

    public static function utcProjection(string $column, string $driver): Expression
    {
        if (! in_array($column, ['created_at', 'read_at'], true)) {
            throw new LogicException('Kolom timestamp notifikasi tidak dikenal.');
        }

        $projection = match ($driver) {
            'mysql', 'mariadb' => "DATE_FORMAT(CONVERT_TZ(`{$column}`, @@session.time_zone, '+00:00'), '%Y-%m-%dT%H:%i:%sZ')",
            'sqlite' => "strftime('%Y-%m-%dT%H:%M:%fZ', `{$column}`)",
            default => throw new LogicException("Driver database not supported for notification timestamps: {$driver}"),
        };

        return new Expression("{$projection} AS `{$column}`");
    }
}
