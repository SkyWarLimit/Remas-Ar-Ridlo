<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLetterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_id' => ['nullable', 'integer', Rule::exists('periods', 'id')],
            'letter_type' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'recipient' => ['required', 'string', 'max:200'],
            'subject' => ['required', 'string', 'max:255'],
            'payload' => ['nullable', 'array'],
            'file' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'letter_type.required' => 'Jenis surat wajib diisi.',
            'letter_type.regex' => 'Jenis surat hanya boleh berisi huruf, angka, garis bawah, atau strip.',
            'recipient.required' => 'Tujuan / penerima surat wajib diisi.',
            'subject.required' => 'Perihal surat wajib diisi.',
            'file.mimes' => 'Lampiran surat harus berupa file PDF.',
            'file.max' => 'Ukuran file PDF maksimal 5 MB.',
        ];
    }
}