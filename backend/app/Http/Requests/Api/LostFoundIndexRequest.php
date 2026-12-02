<?php

namespace App\Http\Requests\Api;

use App\Models\LostFoundItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class LostFoundIndexRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'type' => ['nullable', Rule::in(array_keys(LostFoundItem::TYPES))],
            'category' => ['nullable', Rule::in(array_keys(LostFoundItem::CATEGORIES))],
            'q' => ['nullable', 'string', 'max:80'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            '*.in' => 'Filter yang dipilih tidak tersedia.',
            'q.max' => 'Pencarian paling banyak 80 karakter.',
            'per_page.max' => 'Jumlah per halaman paling banyak 50.',
        ];
    }
}
