<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveRoutineScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'schedule_type' => ['required', 'string', 'max:60'],
            'event_date' => ['required', 'date'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'speaker_name' => ['nullable', 'string', 'max:150'],
            'imam_name' => ['nullable', 'string', 'max:150'],
            'muadzin_name' => ['nullable', 'string', 'max:150'],
            'topic' => ['nullable', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:200'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', Rule::in(['draft', 'published', 'cancelled'])],
        ];
    }

    public function messages(): array
    {
        return [
            'schedule_type.required' => 'Jenis jadwal wajib dipilih.',
            'event_date.required' => 'Tanggal pelaksanaan wajib diisi.',
            'start_time.date_format' => 'Format jam harus JJ:MM (contoh 18:30).',
            'poster.max' => 'Ukuran poster maksimal 2 MB.',
        ];
    }
}