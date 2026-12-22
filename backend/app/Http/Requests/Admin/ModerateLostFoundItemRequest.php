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
        $manage = $this->routeIs('admin.lost-found.photos');
        $publishing = $manage || $this->input('status') === 'published';
        $hasImages = (bool) $this->route('item')->gallery(false);

        return [
            'reviewed' => [$publishing ? 'accepted' : 'sometimes'],
            'private_only' => [$publishing && $hasImages && ! $this->filled('approved_images') ? 'accepted' : 'sometimes'],
            'photo_revision' => [Rule::requiredIf($manage || ($publishing && $hasImages)), 'nullable', 'string', 'size:64'],
            'main_image' => ['nullable', 'uuid'],
            'approved_images' => ['sometimes', 'array', 'max:3'],
            'approved_images.*' => ['uuid', 'distinct'],
            'status' => [$manage ? 'prohibited' : 'required', Rule::in(['published', 'rejected', 'archived'])],
            'reason' => ['required_if:status,rejected,archived', 'nullable', 'string', 'min:5', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reviewed.accepted' => 'Konfirmasikan peninjauan laporan dan pilihan foto.',
            'private_only.accepted' => 'Konfirmasikan bahwa semua foto tetap privat.',
            'photo_revision.required' => 'Muat ulang halaman untuk meninjau foto terbaru.',
            'status.required' => 'Pilih tindakan moderasi.',
            'status.in' => 'Tindakan moderasi tidak valid.',
            'reason.required_if' => 'Alasan wajib diisi untuk menolak atau mengarsipkan laporan.',
            'reason.min' => 'Alasan minimal 5 karakter.',
            'reason.max' => 'Alasan maksimal 2.000 karakter.',
        ];
    }
}
