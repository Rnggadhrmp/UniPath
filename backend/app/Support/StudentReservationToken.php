<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

final class StudentReservationToken
{
    /** Sign the last reservation ID visible when the form is issued, scoped to student and room. */
    public static function issue(int $studentId, int $roomId, int $baselineId): string
    {
        return Crypt::encryptString(implode('|', ['student-reservation', $studentId, $roomId, $baselineId, now()->addHours(2)->timestamp]));
    }

    public static function baseline(mixed $token, int $studentId, int $roomId): ?int
    {
        if (! is_string($token) || strlen($token) > 2048) {
            return null;
        }

        try {
            $parts = explode('|', Crypt::decryptString($token));
        } catch (DecryptException) {
            return null;
        }

        if (count($parts) !== 5) {
            return null;
        }

        [$purpose, $owner, $room, $baseline, $expires] = $parts;

        return $purpose === 'student-reservation' && $owner === (string) $studentId && $room === (string) $roomId
            && ctype_digit($baseline) && ctype_digit($expires) && (int) $expires > now()->timestamp
            ? (int) $baseline
            : null;
    }
}
