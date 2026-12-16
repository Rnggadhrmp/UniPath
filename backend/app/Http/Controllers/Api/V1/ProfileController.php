<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\StudentAccount;
use App\Services\StudentPhoto;
use Illuminate\Http\Request;

final class ProfileController
{
    private function result(array $data = [])
    {
        return response()->json(['success' => true, 'data' => $data])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $request, StudentPhoto $photos)
    {
        $user = $request->user()->loadMissing(['studentProfile.studyProgram', 'studentProfile.campusClass']);

        return $this->result([
            'name' => $user->name, 'login_id' => $user->login_id,
            'program' => $user->studentProfile?->studyProgram?->name,
            'class' => $user->studentProfile?->campusClass?->name,
            'email' => $user->email, 'phone' => $user->phone,
            'has_photo' => $photos->owned($user, $user->avatar_path),
        ]);
    }

    public function photo(Request $request, StudentPhoto $photos)
    {
        return (new StudentAccount($request->user()))->photo($photos);
    }

    public function contact(Request $request)
    {
        (new StudentAccount($request->user()))->contact($request);

        return $this->result();
    }

    public function password(Request $request)
    {
        (new StudentAccount($request->user()))->password($request);

        return $this->result();
    }

    public function upload(Request $request, StudentPhoto $photos)
    {
        (new StudentAccount($request->user()))->upload($request, $photos);

        return $this->result();
    }

    public function remove(Request $request, StudentPhoto $photos)
    {
        (new StudentAccount($request->user()))->remove($request, $photos);

        return $this->result();
    }
}
