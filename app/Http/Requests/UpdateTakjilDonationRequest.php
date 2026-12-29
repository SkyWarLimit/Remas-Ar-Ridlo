<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateTakjilDonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ramadan_day' => ['sometimes', 'required', 'integer', 'between:1,30'],
            'donation_date' => ['sometimes', 'nullable', 'date'],
            'donor_name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'portion_count' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
            'menu_note' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}