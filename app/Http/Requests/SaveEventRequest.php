<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_id' => ['nullable', 'integer', Rule::exists('periods', 'id')],
            'title' => ['required', 'string', 'max:200'],
            'event_category' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'location' => ['nullable', 'string', 'max:200'],
            'poster' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'status' => ['required', Rule::in(['draft', 'published', 'completed', 'cancelled'])],
            'settings' => ['nullable', 'array'],
            'sessions' => ['sometimes', 'array', 'max:50'],
            'sessions.*.title' => ['required_with:sessions', 'string', 'max:200'],
            'sessions.*.session_date' => ['nullable', 'date'],
            'sessions.*.start_time' => ['nullable', 'date_format:H:i'],
            'sessions.*.end_time' => ['nullable', 'date_format:H:i'],
            'sessions.*.location' => ['nullable', 'string', 'max:200'],
            'sessions.*.speaker_name' => ['nullable', 'string', 'max:150'],
            'sessions.*.description' => ['nullable', 'string', 'max:1000'],
            'sessions.*.extra_info' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul event wajib diisi.',
            'event_category.required' => 'Kategori event wajib dipilih.',
            'start_date.required' => 'Tanggal mulai event wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'poster.max' => 'Ukuran poster maksimal 2 MB.',
        ];
    }
}