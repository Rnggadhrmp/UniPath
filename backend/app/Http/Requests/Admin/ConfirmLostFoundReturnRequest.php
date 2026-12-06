<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

final class ConfirmLostFoundReturnRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        return $user !== null && $user->is_active && $user->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'handover_confirmed' => ['required', 'accepted'],
            'note' => ['required', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'handover_confirmed.accepted' => 'Konfirmasi serah terima fisik wajib diberikan.',
            'note.required' => 'Catatan serah terima wajib diisi.',
            'note.min' => 'Catatan minimal 5 karakter.',
            'note.max' => 'Catatan maksimal 2.000 karakter.',
        ];
    }
}
