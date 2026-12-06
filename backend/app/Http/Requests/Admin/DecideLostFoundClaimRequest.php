<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DecideLostFoundClaimRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        return $user !== null && $user->is_active && $user->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['approved', 'rejected'])],
            'reason' => ['required_if:status,rejected', 'nullable', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Pilih keputusan klaim.',
            'status.in' => 'Keputusan klaim tidak valid.',
            'reason.required_if' => 'Alasan wajib diisi saat menolak klaim.',
            'reason.min' => 'Alasan minimal 5 karakter.',
            'reason.max' => 'Alasan maksimal 2.000 karakter.',
        ];
    }
}
