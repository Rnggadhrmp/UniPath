<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class VerifyBuildingCoordinatesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->role === 'admin';
    }

    public function rules(): array
    {
        return ['confirmation' => ['required', 'accepted']];
    }

    public function attributes(): array
    {
        return ['confirmation' => 'konfirmasi pemeriksaan koordinat'];
    }

    public function messages(): array
    {
        return ['confirmation.accepted' => 'Konfirmasikan bahwa koordinat sudah diperiksa dari sumber yang dapat dipercaya.'];
    }
}
