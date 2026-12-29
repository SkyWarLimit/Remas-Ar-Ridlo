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
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'portion_count' => ['required', 'integer', 'min:1', 'max:10000'],
            'menu_note' => ['required', 'string', 'max:500'],
            'delivery_method' => ['required', Rule::in(['diantar_donatur', 'diambil_panitia'])],
        ];
    }

    public function messages(): array
    {
        return [
            'ramadan_day.between' => 'Hari Ramadan harus di antara 1 sampai 30.',
            'donor_name.required' => 'Nama donatur takjil wajib diisi.',
            'phone.required' => 'No. WhatsApp / HP donatur wajib diisi.',
            'address.required' => 'Alamat donatur wajib diisi.',
            'portion_count.required' => 'Perkiraan jumlah porsi wajib diisi.',
            'portion_count.min' => 'Jumlah porsi harus lebih dari 0.',
            'menu_note.required' => 'Catatan menu wajib diisi (hanya tampil untuk pengurus).',
            'delivery_method.required' => 'Metode pengantaran/pengambilan takjil wajib dipilih.',
            'delivery_method.in' => 'Pilihan metode serah terima tidak valid.',
        ];
    }
}