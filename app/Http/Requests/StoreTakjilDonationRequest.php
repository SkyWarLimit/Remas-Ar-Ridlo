<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
            'address' => ['required', 'string', 'max:500'],
            'portion_count' => ['required', 'integer', 'min:1', 'max:10000'],
            'menu_note' => ['required', 'string', 'max:500'],
            'delivery_method' => ['required', Rule::in(['diantar_donatur', 'diambil_panitia'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Validasi jumlah digit WhatsApp agar sinkron dengan form Zakat & Qurban (8–15 digit)
                $rawPhone = (string) $this->input('phone', '');
                if ($rawPhone !== '' && ! $validator->errors()->has('phone')) {
                    $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';
                    if (strlen($digits) < 8 || strlen($digits) > 15) {
                        $validator->errors()->add(
                            'phone',
                            'No. WhatsApp / HP tidak valid. Masukkan 8 sampai 15 digit angka (contoh: 081234567890).'
                        );
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.required' => 'Periode aktif wajib dipilih.',
            'period_id.integer' => 'Periode tidak valid.',
            'period_id.exists' => 'Periode yang dipilih tidak ditemukan.',
            'ramadan_day.required' => 'Hari Ramadan wajib dipilih.',
            'ramadan_day.integer' => 'Hari Ramadan harus berupa bilangan bulat.',
            'ramadan_day.between' => 'Hari Ramadan harus di antara 1 sampai 30.',
            'donation_date.date' => 'Format tanggal donasi tidak valid.',
            'donor_name.required' => 'Nama donatur takjil wajib diisi.',
            'donor_name.string' => 'Nama donatur takjil harus berupa teks.',
            'donor_name.max' => 'Nama donatur takjil maksimal 150 karakter.',
            'phone.required' => 'No. WhatsApp / HP donatur wajib diisi.',
            'phone.string' => 'No. WhatsApp / HP donatur harus berupa teks.',
            'phone.max' => 'No. WhatsApp / HP donatur maksimal 30 karakter.',
            'phone.regex' => 'Format No. WhatsApp / HP tidak valid. Gunakan angka, spasi, +, -, atau tanda kurung.',
            'address.required' => 'Alamat donatur wajib diisi.',
            'address.string' => 'Alamat donatur harus berupa teks.',
            'address.max' => 'Alamat donatur maksimal 500 karakter.',
            'portion_count.required' => 'Perkiraan jumlah porsi wajib diisi.',
            'portion_count.integer' => 'Jumlah porsi harus berupa bilangan bulat.',
            'portion_count.min' => 'Jumlah porsi harus lebih dari 0.',
            'portion_count.max' => 'Jumlah porsi maksimal 10.000.',
            'menu_note.required' => 'Catatan menu wajib diisi (hanya tampil untuk pengurus).',
            'menu_note.string' => 'Catatan menu harus berupa teks.',
            'menu_note.max' => 'Catatan menu maksimal 500 karakter.',
            'delivery_method.required' => 'Metode pengantaran/pengambilan takjil wajib dipilih.',
            'delivery_method.in' => 'Pilihan metode serah terima tidak valid.',
        ];
    }
}