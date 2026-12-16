<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class StudentRecovery
{
    private const TABLE = 'student_recovery_codes';

    public function ready(): bool
    {
        return Schema::hasTable(self::TABLE) && Schema::hasColumn('users', 'student_session_version');
    }

    public function students()
    {
        return User::where('role', 'student')->where('is_active', true);
    }

    private function digest(#[\SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', strtoupper(str_replace(['-', ' '], '', $code)), config('app.key'));
    }

    public function issue(User $admin, int $studentId): array
    {
        return DB::transaction(function () use ($admin, $studentId) {
            User::where('role', 'admin')->where('is_active', true)->lockForUpdate()->findOrFail($admin->id);
            $student = $this->students()->lockForUpdate()->findOrFail($studentId);
            $this->invalidate($student->id, $admin->id);
            $plain = implode('-', str_split(strtoupper(bin2hex(random_bytes(10))), 5));
            $expires = now()->addMinutes(max(1, (int) config('unipath.recovery_minutes', 10)));
            DB::table(self::TABLE)->insert(['student_id' => $student->id, 'issued_by' => $admin->id, 'session_version' => $student->student_session_version, 'digest' => $this->digest($plain), 'issued_at' => now(), 'expires_at' => $expires]);

            return ['student' => $student, 'code' => $plain, 'expires' => $expires];
        });
    }

    private function invalidate(int $studentId, int $adminId): int
    {
        return DB::table(self::TABLE)->where('student_id', $studentId)->whereNotNull('digest')->update(['digest' => null, 'revoked_at' => now(), 'revoked_by' => $adminId]);
    }

    public function revoke(User $admin, int $studentId): void
    {
        DB::transaction(function () use ($admin, $studentId) {
            User::where('role', 'admin')->where('is_active', true)->lockForUpdate()->findOrFail($admin->id);
            $student = User::where('role', 'student')->lockForUpdate()->findOrFail($studentId);
            $this->invalidate($student->id, $admin->id);
        });
    }

    // Semua operasi mengunci mahasiswa lebih dahulu agar penerbitan dan penukaran tidak bersilangan.
    public function redeem(string $nim, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): bool
    {
        return DB::transaction(function () use ($nim, $code, $password) {
            $student = $this->students()->where('login_id', $nim)->lockForUpdate()->first();
            $row = DB::table(self::TABLE)->where('student_id', $student?->id ?? 0)->latest('id')->lockForUpdate()->first();
            $match = hash_equals($row->digest ?? str_repeat('0', 64), $this->digest($code));
            if (! $match || ! $student || ! $row?->digest || $row->session_version != (int) $student->student_session_version) {
                return false;
            }
            $used = DB::table(self::TABLE)->where('id', $row->id)->whereNotNull('digest')->where('expires_at', '>', now())->update(['digest' => null, 'redeemed_at' => now()]);
            if ($used !== 1) {
                return false;
            }
            if (Hash::check($password, $student->password)) {
                throw ValidationException::withMessages(['password' => 'Pilih kata sandi baru yang berbeda.']);
            }
            self::rotatePassword($student, $password);

            return true;
        });
    }

    // Dipanggil hanya dalam transaksi dengan kunci baris users.
    public static function rotatePassword(User $student, #[\SensitiveParameter] string $password): void
    {
        $student->password = Hash::make($password);
        $student->student_session_version++;
        $student->saveOrFail();
        $student->tokens()->delete();
        if ($student->email) {
            DB::table('password_reset_tokens')->where('email', $student->email)->delete();
        }
    }
}
