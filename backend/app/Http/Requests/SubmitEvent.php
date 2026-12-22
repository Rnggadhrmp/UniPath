<?php

namespace App\Http\Requests;

use App\Models\EventSubmission;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SubmitEvent extends FormRequest
{
    public function rules(): array
    {
        $internal = ['exclude_unless:mode,internal', 'required'];
        $date = ['required', 'date_format:Y-m-d\TH:i', 'after_or_equal:2000-01-01', 'before:2100-01-01'];

        return [
            'request_id' => 'required|uuid',
            'title' => 'required|string|max:180', 'category' => 'required|string|max:80', 'organizer' => 'required|string|max:150',
            'contact_name' => 'required|string|max:150', 'contact_value' => ['required', 'string', 'max:254', function ($k, $v, $fail) {
                if (! is_string($v) || (! filter_var($v, FILTER_VALIDATE_EMAIL) && ! preg_match('/^\+?[0-9]{8,16}$/D', $v))) {
                    $fail('Gunakan email atau nomor telepon 8–16 digit.');
                }
            }],
            'description' => 'required|string|max:10000', 'location' => 'required|string|max:255',
            'information_url' => ['nullable', 'string', 'max:2048', 'url:https'],
            'starts_at' => $date, 'ends_at' => [...$date, 'after:starts_at'],
            'poster' => 'required|file|image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=4096,max_height=4096',
            'mode' => ['required', Rule::in(array_keys(EventSubmission::MODES))],
            'external_url' => ['exclude_unless:mode,external', 'required', 'string', 'max:2048', 'url:https', function ($k, $v, $fail) {
                if (! is_string($v)) {
                    return;
                }
                $host = strtolower(parse_url($v, PHP_URL_HOST) ?: '');
                if (! preg_match('/^[a-z0-9.-]+\.[a-z]{2,63}$/D', $host) || Str::endsWith($host, ['.local', '.internal', '.localhost', '.test']) || parse_url($v, PHP_URL_USER) !== null) {
                    $fail('Gunakan alamat HTTPS resmi penyelenggara.');
                }
            }],
            'quota' => [...$internal, 'integer', 'min:1', 'max:2147483647'],
            'opens_at' => [...$internal, ...$date], 'closes_at' => [...$internal, ...$date, 'after:opens_at', 'before_or_equal:starts_at'],
            'allow_cancel' => [...$internal, 'boolean'], 'free' => [...$internal, 'accepted'],
        ];
    }

    public function after(): array
    {
        return [function ($validator) {
            $internal = ['quota', 'opens_at', 'closes_at', 'allow_cancel', 'free'];
            $blocked = match ($this->input('mode')) {
                'internal' => ['external_url'],'external' => $internal,default => [...$internal, 'external_url']
            };
            foreach ($blocked as $field) {
                if ($this->filled($field)) {
                    $validator->errors()->add($field, 'Hapus isian yang tidak sesuai metode pendaftaran.');
                }
            }
        }];
    }

    public function submissionData(): array
    {
        $d = $this->safe()->except(['poster', 'free']);
        foreach (['starts_at', 'ends_at', 'opens_at', 'closes_at'] as $k) {
            if (isset($d[$k])) {
                $d[$k] = CarbonImmutable::parse($d[$k], 'Asia/Jakarta')->utc()->toDateTimeString();
            }
        }

        return $d;
    }
}
