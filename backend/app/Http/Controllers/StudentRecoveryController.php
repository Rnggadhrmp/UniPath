<?php

namespace App\Http\Controllers;

use App\Services\StudentRecovery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

final class StudentRecoveryController extends Controller
{
    public function show(StudentRecovery $recovery)
    {
        return response()->view('portal.auth.recovery', ['ready' => $recovery->ready()])->header('Cache-Control', 'private, no-store');
    }

    public function reset(Request $request, StudentRecovery $recovery)
    {
        abort_unless($recovery->ready(), 503);
        $input = $request->only('login_id', 'recovery_code', 'password', 'password_confirmation');
        $request->request->remove('recovery_code');
        $validator = Validator::make($input, [
            'login_id' => 'required|string|max:40',
            'recovery_code' => 'required|string|max:32',
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', function ($key, $value, $fail) {
                if (! is_string($value) || strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('Kata sandi tidak valid atau melebihi 72 byte.');
                }
            }],
        ], ['login_id.*' => 'Masukkan NIM, maksimal 40 karakter.', 'recovery_code.*' => 'Masukkan kode dari petugas.', 'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.', 'password.*' => 'Gunakan minimal 12 karakter dan maksimal 72 byte.']);
        if ($validator->fails()) {
            return to_route('portal.recovery')->withErrors($validator);
        }
        if (! $recovery->redeem($input['login_id'], $input['recovery_code'], $input['password'])) {
            return to_route('portal.recovery')->withErrors(['recovery' => 'NIM atau kode tidak sesuai, sudah digunakan, atau kedaluwarsa.']);
        }

        return to_route('portal.login')->with('recovered', true);
    }

    public function index(Request $request, StudentRecovery $recovery)
    {
        $ready = $recovery->ready();
        $students = $ready ? $recovery->students()->orderBy('name')->get(['id', 'name', 'login_id']) : collect();
        $nonce = bin2hex(random_bytes(24));
        $request->session()->put('recovery_form', $nonce);

        return view('admin.recovery', compact('ready', 'students', 'nonce'));
    }

    public function manage(Request $request, StudentRecovery $recovery)
    {
        abort_unless($recovery->ready(), 503);
        $data = $request->validate(['student_id' => 'required|integer|min:1', 'action' => 'required|in:issue,revoke', 'verified' => 'required_if:action,issue|accepted_if:action,issue', 'nonce' => 'required|string'], ['student_id.*' => 'Pilih mahasiswa.', 'verified.*' => 'Konfirmasi pemeriksaan identitas terlebih dahulu.']);
        if (! hash_equals((string) $request->session()->pull('recovery_form'), $data['nonce'])) {
            return to_route('admin.recovery')->withErrors(['nonce' => 'Formulir sudah digunakan. Silakan pilih kembali.']);
        }
        $admin = $request->user('admin');
        if ($data['action'] === 'revoke') {
            $recovery->revoke($admin, $data['student_id']);

            return to_route('admin.recovery')->with('status', 'Kode pemulihan sebelumnya tidak lagi berlaku.');
        }

        return response()->view('admin.recovery', $recovery->issue($admin, $data['student_id']))->header('Cache-Control', 'private, no-store');
    }
}
