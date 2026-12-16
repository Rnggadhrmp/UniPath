<?php

namespace App\Http\Controllers;

use App\Services\StudentAccount;
use App\Services\StudentPhoto;
use Illuminate\Http\Request;

final class StudentProfileController extends Controller
{
    public function show(Request $request)
    {
        $student = $request->user('student')->loadMissing(['studentProfile.studyProgram', 'studentProfile.campusClass']);
        $section = $request->query('bagian', 'profil');
        abort_unless(in_array($section, ['profil', 'kontak', 'foto', 'sandi', 'tampilan'], true), 404);

        return view('portal.auth.profile', compact('student', 'section'));
    }

    private function account(Request $request): StudentAccount
    {
        return new StudentAccount($request->user('student'), (int) $request->session()->get('portal.student_version', 0));
    }

    public function contact(Request $request)
    {
        $this->account($request)->contact($request);

        return to_route('portal.profile.show')->with('profile_status', 'Nomor telepon diperbarui.');
    }

    public function password(Request $request)
    {
        $version = $this->account($request)->password($request);
        $request->user('student')->refresh();
        $request->session()->regenerate(true);
        $request->session()->put('portal.student_version', (int) $version);

        return to_route('portal.profile.show')->with('profile_status', 'Kata sandi diperbarui. Masuk kembali di perangkat lain dan Android.');
    }

    public function photo(Request $request, StudentPhoto $photos)
    {
        return $this->account($request)->photo($photos);
    }

    public function upload(Request $request, StudentPhoto $photos)
    {
        $this->account($request)->upload($request, $photos);

        return to_route('portal.profile.show')->with('profile_status', 'Foto profil disimpan.');
    }

    public function remove(Request $request, StudentPhoto $photos)
    {
        $this->account($request)->remove($request, $photos);

        return to_route('portal.profile.show')->with('profile_status', 'Foto profil dihapus.');
    }
}
