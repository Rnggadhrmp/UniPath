<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

final class StudentAccount
{
    public function __construct(private User $owner, private ?int $webVersion = null) {}

    private function lockedStudent(): User
    {
        $user = User::whereKey($this->owner->id)->where('role', 'student')->where('is_active', true)->lockForUpdate()->firstOrFail();
        if ($this->webVersion !== null) {
            abort_unless((int) $user->student_session_version === $this->webVersion, 403);
        } else {
            // Recheck after taking the lock in case a password rotation revoked the token.
            $token = $this->owner->currentAccessToken();
            abort_unless($token && $user->tokens()->whereKey($token->getKey())->exists(), 401);
        }

        return $user;
    }

    public function contact(Request $request)
    {
        $data = $request->validate(['phone' => ['present', 'nullable', 'string', 'regex:/^\+?[0-9]{7,15}$/D']], ['phone.*' => 'Gunakan 7–15 angka dengan tanda + opsional di awal.']);
        DB::transaction(function () use ($data) {
            $user = $this->lockedStudent();
            $user->phone = $data['phone'];
            $user->saveOrFail();
        });
    }

    public function password(Request $request)
    {
        $data = $request->validate(['current_password' => ['required', 'string', 'max:72'], 'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', 'different:current_password', function ($attribute, $value, $fail) {
            if (! is_string($value) || strlen($value) > 72 || str_contains($value, "\0")) {
                $fail('Kata sandi tidak valid atau melebihi 72 byte.');
            }
        }]], ['current_password.*' => 'Masukkan kata sandi saat ini.', 'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.', 'password.different' => 'Gunakan kata sandi yang berbeda.', 'password.*' => 'Gunakan minimal 12 karakter dan maksimal 72 byte.']);
        $version = DB::transaction(function () use ($data) {
            $user = $this->lockedStudent();
            if (! isset($user->student_session_version)) {
                throw ValidationException::withMessages(['password' => 'Perubahan kata sandi belum tersedia.']);
            }
            if (! Hash::check($data['current_password'], $user->password)) {
                throw ValidationException::withMessages(['current_password' => 'Kata sandi saat ini tidak sesuai.']);
            }
            StudentRecovery::rotatePassword($user, $data['password']);

            return $user->student_session_version;
        });

        return $version;
    }

    public function photo(StudentPhoto $photos)
    {
        $user = $this->owner;
        abort_unless($photos->owned($user, $user->avatar_path), 404);

        return response()->file($photos->disk()->path($user->avatar_path), [
            'Cache-Control' => 'no-store',
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
        ])->setPrivate();
    }

    public function upload(Request $request, StudentPhoto $photos)
    {
        $request->validate(['photo' => ['bail', 'required', 'file', 'max:2048', 'extensions:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'dimensions:min_width=1,min_height=1,max_width=4096,max_height=4096']], ['photo.*' => 'Pilih gambar JPG atau PNG yang valid, maksimal 2 MB dan 4096 × 4096 piksel.']);

        return $this->replace($photos, $photos->encode($request->file('photo')));
    }

    public function remove(Request $request, StudentPhoto $photos)
    {
        $request->validate(['confirm' => 'accepted'], ['confirm.*' => 'Konfirmasikan penghapusan foto.']);

        return $this->replace($photos, null);
    }

    private function replace(StudentPhoto $photos, ?string $jpeg)
    {
        $new = null;
        try {
            DB::transaction(function () use ($photos, $jpeg, &$new) {
                $user = $this->lockedStudent();
                $old = $user->avatar_path;
                if ($jpeg !== null) {
                    $new = 'student-avatars/'.$user->id.'/'.bin2hex(random_bytes(24)).'.jpg';
                    $photos->store($new, $jpeg);
                }
                $user->avatar_path = $new;
                $user->saveOrFail();
                DB::afterCommit(fn () => $photos->cleanup($user, $old));
            });
        } catch (\Throwable $e) {
            $photos->cleanup($this->owner, $new);
            if ($e instanceof HttpExceptionInterface || $e instanceof ModelNotFoundException) {
                throw $e;
            }

            throw ValidationException::withMessages(['photo' => 'Foto belum dapat diperbarui. Coba lagi nanti.']);
        }

        $this->owner->avatar_path = $new;
    }
}
