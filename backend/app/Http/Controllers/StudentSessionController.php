<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class StudentSessionController extends Controller
{
    public const SESSION_KEY = 'portal.student_session';

    public function create(Request $request): Response|RedirectResponse
    {
        $user = $request->user('web');

        if ($this->hasStudentSession($request) && ! $this->isActiveStudent($request)) {
            $this->invalidateStudentSession($request);

            return $this->unavailable();
        }

        if ($user) {
            if (! $user->is_active) {
                return $this->unavailable();
            }

            return redirect()->route(match ($user->role) {
                'student' => $this->hasStudentSession($request) ? 'portal.account' : 'portal.home',
                'admin' => 'admin.dashboard',
                default => 'portal.home',
            });
        }

        return response()->view('portal.auth.login', [
            'accountRequested' => $request->session()->get('url.intended') === route('portal.account'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): Response|RedirectResponse
    {
        if ($request->user('web')) {
            return $this->create($request);
        }

        $validator = Validator::make($request->only('login_id', 'password'), [
            'login_id' => ['required', 'string', 'max:40'],
            'password' => ['required', 'string', 'max:72'],
        ], [
            'login_id.required' => 'Masukkan NIM.',
            'login_id.string' => 'NIM harus berupa teks.',
            'login_id.max' => 'NIM paling banyak 40 karakter.',
            'password.required' => 'Masukkan kata sandi.',
            'password.string' => 'Kata sandi harus berupa teks.',
            'password.max' => 'Kata sandi paling banyak 72 karakter.',
        ]);

        if ($validator->fails()) {
            $loginId = $request->input('login_id');

            return redirect()->route('portal.login')->withErrors($validator)
                ->withInput(is_string($loginId) && mb_strlen($loginId) <= 40 ? ['login_id' => $loginId] : []);
        }

        $credentials = $validator->validated();

        if (! Auth::guard('web')->attempt($credentials + ['role' => 'student', 'is_active' => true])) {
            return redirect()->route('portal.login')
                ->withErrors(['credentials' => 'NIM atau kata sandi tidak sesuai.'])
                ->withInput(['login_id' => $credentials['login_id']]);
        }

        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $request->session()->put(self::SESSION_KEY, true);

        return redirect()->route('portal.account');
    }

    public function account(Request $request): Response
    {
        if (! $this->hasStudentSession($request) || ! $this->isActiveStudent($request)) {
            if ($this->hasStudentSession($request)) {
                $this->invalidateStudentSession($request);
            }

            return $this->unavailable();
        }

        $user = $request->user('web');
        $user->loadMissing(['studentProfile.studyProgram', 'studentProfile.campusClass']);

        return response()->view('portal.auth.account', [
            'name' => $user->name,
            'program' => $user->studentProfile?->studyProgram?->name,
            'className' => $user->studentProfile?->campusClass?->name,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function destroy(Request $request): Response|RedirectResponse
    {
        if (! $this->hasStudentSession($request)) {
            return $this->unavailable();
        }

        $this->invalidateStudentSession($request);

        return redirect()->route('portal.login');
    }

    private function hasStudentSession(Request $request): bool
    {
        return $request->session()->get(self::SESSION_KEY) === true;
    }

    private function isActiveStudent(Request $request): bool
    {
        $user = $request->user('web');

        return $user?->role === 'student' && $user->is_active;
    }

    private function invalidateStudentSession(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }

    private function unavailable(): Response
    {
        return response()->view('portal.auth.unavailable', [
            'title' => 'Akun mahasiswa tidak dapat diakses',
            'message' => 'Halaman ini tersedia untuk mahasiswa dengan akun UniPath yang aktif.',
        ], 403)->header('Cache-Control', 'private, no-store');
    }
}
