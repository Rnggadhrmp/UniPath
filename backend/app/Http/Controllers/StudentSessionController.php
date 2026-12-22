<?php

namespace App\Http\Controllers;

use App\Http\Middleware\EnsureStudentPortalSession;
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
        $user = $request->user('student');

        if (EnsureStudentPortalSession::marked($request) && ! EnsureStudentPortalSession::activeStudent($request)) {
            EnsureStudentPortalSession::revoke($request);

            return EnsureStudentPortalSession::unavailable();
        }

        if ($user) {
            if (! $user->is_active) {
                return EnsureStudentPortalSession::unavailable();
            }

            return EnsureStudentPortalSession::marked($request)
                ? redirect()->route('portal.account')
                : EnsureStudentPortalSession::unavailable();
        }

        return response()->view('portal.auth.login', [
            'accountRequested' => $request->session()->get('url.intended') === route('portal.account'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): Response|RedirectResponse
    {
        if ($request->user('student')) {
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

        if (! Auth::guard('student')->attempt($credentials + ['role' => 'student', 'is_active' => true])) {
            return redirect()->route('portal.login')
                ->withErrors(['credentials' => 'NIM atau kata sandi tidak sesuai.'])
                ->withInput(['login_id' => $credentials['login_id']]);
        }

        return $this->complete($request);
    }

    public function demo(Request $request): RedirectResponse
    {
        Auth::guard('student')->login(\App\Services\ExhibitionDemo::student());
        return $this->complete($request);
    }

    private function complete(Request $request): RedirectResponse
    {
        $request->session()->regenerate();
        $request->session()->forget('url.intended');
        $request->session()->put(self::SESSION_KEY, true);
        $request->session()->put('portal.student_version', (int) $request->user('student')->student_session_version);

        return redirect()->route('portal.account');
    }

    public function account(Request $request): Response
    {
        $user = $request->user('student');
        $user->loadMissing(['studentProfile.studyProgram', 'studentProfile.campusClass']);

        return response()->view('portal.auth.account', [
            'name' => $user->name,
            'program' => $user->studentProfile?->studyProgram?->name,
            'className' => $user->studentProfile?->campusClass?->name,
        ]);
    }

    public function destroy(Request $request): Response|RedirectResponse
    {
        if (! EnsureStudentPortalSession::marked($request)) {
            return EnsureStudentPortalSession::unavailable();
        }

        EnsureStudentPortalSession::revoke($request);

        return redirect()->route('portal.login');
    }
}
