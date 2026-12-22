<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $credentials = $request->validated();
        $user = app(Timebox::class)->call(function (Timebox $timebox) use ($credentials): ?User {
            $user = User::query()->where('login_id', $credentials['login_id'])->first();
            if (! $user || ! Hash::check($credentials['password'], $user->password) || ! $user->is_active) {
                return null;
            }
            $timebox->returnEarly();

            return $user;
        }, 200000);
        if (! $user) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'Login gagal. Periksa kredensial dan coba kembali.',
                'errors' => (object) [],
            ], 401);
        }

        if ($user->role === 'admin') {
            return response()->json([
                'success' => false,
                'code' => 'MOBILE_LOGIN_FORBIDDEN',
                'message' => 'Akun ini tidak dapat digunakan untuk login aplikasi mobile.',
                'errors' => (object) [],
            ], 403);
        }

        if (! in_array($user->role, ['student', 'lecturer'], true)) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_CREDENTIALS',
                'message' => 'Login gagal. Periksa kredensial dan coba kembali.',
                'errors' => (object) [],
            ], 401);
        }

        return $this->issue($user);
    }

    public function demo(): JsonResponse
    {
        return $this->issue(\App\Services\ExhibitionDemo::student());
    }

    private function issue(User $user): JsonResponse
    {
        $user->load(['studentProfile.studyProgram', 'studentProfile.campusClass', 'lecturerProfile.studyProgram']);
        $expiresAt = now()->addMinutes(max(1, (int) config('unipath.mobile_token_ttl_minutes', 43200)));
        $prefix = $user->getConnection()->getTablePrefix();
        $token = $user->createToken('mobile', ['*'], $expiresAt)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'token_type' => 'Bearer',
                'access_token' => $prefix === \App\Services\ExhibitionDemo::generation() ? "demo.$prefix.$token" : $token,
                'user' => $this->userSummary($user),
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user();
        $user->loadMissing(['studentProfile.studyProgram', 'studentProfile.campusClass', 'lecturerProfile.studyProgram']);

        return response()->json([
            'success' => true,
            'message' => 'Profil aktif.',
            'data' => $this->userSummary($user),
        ]);
    }

    public function logout(): JsonResponse
    {
        request()->user()->currentAccessToken()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
            'data' => null,
        ]);
    }

    /** @return array{id: string, role: string, login_id: string, name: string, program: ?string, class: ?string} */
    private function userSummary(User $user): array
    {
        return [
            ...($user->getConnection()->getTablePrefix() === \App\Services\ExhibitionDemo::generation() ? ['exhibition_demo' => true] : []),
            'id' => (string) $user->getKey(),
            'role' => $user->role,
            'login_id' => $user->login_id,
            'name' => $user->name,
            'program' => $user->role === 'student'
                ? $user->studentProfile?->studyProgram?->name
                : $user->lecturerProfile?->studyProgram?->name,
            'class' => $user->role === 'student' ? $user->studentProfile?->campusClass?->name : null,
        ];
    }
}
