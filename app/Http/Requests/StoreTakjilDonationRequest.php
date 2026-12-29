<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTakjilDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_id' => ['required', 'integer', Rule::exists('periods', 'id')],
            'ramadan_day' => ['required', 'integer', 'between:1,30'],
            'donation_date' => ['nullable', 'date'],
            'donor_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'portion_count' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'menu_note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'ramadan_day.between' => 'Hari Ramadan harus di antara 1 sampai 30.',
            'donor_name.required' => 'Nama donatur takjil wajib diisi.',
            'portion_count.min' => 'Jumlah porsi harus lebih dari 0.',
        ];
    }
}