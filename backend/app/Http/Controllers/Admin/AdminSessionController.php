<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminSessionController extends Controller
{
    public function create(): View|RedirectResponse
    {
        if (Auth::guard('admin')->user()?->role === 'admin' && Auth::guard('admin')->user()?->is_active) {
            return redirect()->route('admin.dashboard');
        }

        abort_if(Auth::guard('admin')->check(), 403);

        return view('admin.auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        abort_if(Auth::guard('admin')->check(), 403);

        $credentials = [
            'login_id' => trim($request->string('login_id')->toString()),
            'password' => $request->string('password')->toString(),
            'role' => 'admin',
            'is_active' => true,
        ];

        if (! Auth::guard('admin')->attempt($credentials)) {
            return back()
                ->withErrors(['login_id' => 'Login ID atau kata sandi tidak sesuai.'])
                ->onlyInput('login_id');
        }

        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }
}
