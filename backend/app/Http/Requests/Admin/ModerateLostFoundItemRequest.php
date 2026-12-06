<?php

namespace App\Http\Requests\Admin;

use App\Models\LostFoundItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ModerateLostFoundItemRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user('admin');
        return $user !== null && $user->is_active && $user->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'status' => ['required', Rule::in(['published', 'rejected', 'archived'])],
            'reason' => ['required_if:status,rejected,archived', 'nullable', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'status.required' => 'Pilih tindakan moderasi.',
            'status.in' => 'Tindakan moderasi tidak valid.',
            'reason.required_if' => 'Alasan wajib diisi untuk menolak atau mengarsipkan laporan.',
            'reason.min' => 'Alasan minimal 5 karakter.',
            'reason.max' => 'Alasan maksimal 2.000 karakter.',
        ];
    }
}
