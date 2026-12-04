<?php

namespace App\Support;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

final class StudentSubmissionToken
{
    /** Bind a server-generated UUID to the student, action purpose, and two-hour validity window. */
    public static function issue(string $purpose, string $studentId): string
    {
        return Crypt::encryptString(implode('|', [$purpose, $studentId, Str::uuid(), now()->addHours(2)->timestamp]));
    }

    public static function submissionId(mixed $token, string $purpose, string $studentId): ?string
    {
        if (! is_string($token) || strlen($token) > 2048) {
            return null;
        }

        try {
            $parts = explode('|', Crypt::decryptString($token));
        } catch (DecryptException) {
            return null;
        }

        if (count($parts) !== 4) {
            return null;
        }

        [$tokenPurpose, $owner, $uuid, $expires] = $parts;

        return $tokenPurpose === $purpose && $owner === $studentId && Str::isUuid($uuid)
            && ctype_digit($expires) && (int) $expires > now()->timestamp ? $uuid : null;
    }
}
