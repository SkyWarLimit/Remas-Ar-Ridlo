<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
            'phone' => ['sometimes', 'required', 'string', 'max:30'],
            'address' => ['sometimes', 'required', 'string', 'max:500'],
            'portion_count' => ['sometimes', 'required', 'integer', 'min:1', 'max:10000'],
            'menu_note' => ['sometimes', 'required', 'string', 'max:500'],
            'delivery_method' => ['sometimes', 'required', Rule::in(['diantar_donatur', 'diambil_panitia'])],
        ];
    }

    public function messages(): array
    {
        return [
            'ramadan_day.between' => 'Hari Ramadan harus di antara 1 sampai 30.',
            'donor_name.required' => 'Nama donatur takjil wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'address.required' => 'Alamat donatur wajib diisi.',
            'portion_count.required' => 'Perkiraan jumlah porsi wajib diisi.',
            'portion_count.min' => 'Jumlah porsi harus lebih dari 0.',
            'menu_note.required' => 'Catatan menu wajib diisi (hanya tampil ke pengurus).',
            'delivery_method.required' => 'Pilih metode pengantaran atau pengambilan takjil.',
            'delivery_method.in' => 'Metode pengantaran/pengambilan takjil tidak valid.',
        ];
    }
}