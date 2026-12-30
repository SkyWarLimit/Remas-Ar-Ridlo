<?php

namespace App\Http\Requests;

use App\Enums\PaymentMedium;
use App\Enums\ZakatCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateZakatTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ledger_ref' => ['sometimes', 'nullable', 'string', 'max:100'],
            'muzakki_name' => ['sometimes', 'required', 'string', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'rt_rw' => ['sometimes', 'nullable', 'string', 'max:30'],
            'show_on_board' => ['sometimes', 'boolean'],
            'items' => ['sometimes', 'nullable', 'array', 'min:1', 'max:20'],
            'items.*.category' => ['required_with:items', Rule::enum(ZakatCategory::class)],
            'items.*.payment_medium' => ['required_with:items', Rule::enum(PaymentMedium::class)],
            'items.*.qty' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'items.*.rice_kg' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
            'items.*.cash_amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->exists('phone') && ! $validator->errors()->has('phone')) {
                    $rawPhone = $this->input('phone');
                    if (is_string($rawPhone) && trim($rawPhone) !== '') {
                        $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';
                        if (strlen($digits) < 8 || strlen($digits) > 15) {
                            $validator->errors()->add(
                                'phone',
                                'No. WhatsApp / HP tidak valid. Masukkan 8 sampai 15 digit angka (contoh: 081234567890).'
                            );
                        }
                    }
                }

                $items = $this->input('items');
                if (! is_array($items)) {
                    return;
                }

                foreach ($items as $index => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $medium = $item['payment_medium'] ?? null;

                    if ($medium === PaymentMedium::Beras->value) {
                        $rice = $item['rice_kg'] ?? null;
                        if ($rice === null || $rice === '' || (float) $rice <= 0) {
                            $validator->errors()->add(
                                "items.{$index}.rice_kg",
                                'Berat beras (kg) wajib diisi lebih dari 0.'
                            );
                        }
                    }

                    if ($medium === PaymentMedium::Uang->value) {
                        $cash = $item['cash_amount'] ?? null;
                        if ($cash === null || $cash === '' || (int) $cash <= 0) {
                            $validator->errors()->add(
                                "items.{$index}.cash_amount",
                                'Nominal uang (Rp) wajib diisi lebih dari 0.'
                            );
                        }
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'ledger_ref.max' => 'Referensi buku maksimal 100 karakter.',
            'muzakki_name.required' => 'Nama muzakki wajib diisi.',
            'muzakki_name.max' => 'Nama muzakki maksimal 150 karakter.',
            'phone.max' => 'No. WhatsApp / HP maksimal 30 karakter.',
            'rt_rw.max' => 'RT/RW maksimal 30 karakter.',
            'items.min' => 'Minimal harus ada 1 rincian setoran.',
            'items.max' => 'Maksimal 20 baris rincian setoran per transaksi.',
            'items.*.category.required_with' => 'Kategori setoran wajib dipilih.',
            'items.*.category.enum' => 'Kategori setoran tidak valid.',
            'items.*.payment_medium.required_with' => 'Medium pembayaran wajib dipilih.',
            'items.*.payment_medium.enum' => 'Medium pembayaran tidak valid.',
            'items.*.qty.integer' => 'Jumlah jiwa / hari harus berupa bilangan bulat.',
            'items.*.qty.min' => 'Jumlah jiwa / hari minimal 1.',
            'items.*.qty.max' => 'Jumlah jiwa / hari maksimal 1.000.',
            'items.*.rice_kg.numeric' => 'Berat beras harus berupa angka.',
            'items.*.rice_kg.gt' => 'Berat beras harus lebih dari 0 kg.',
            'items.*.rice_kg.max' => 'Berat beras maksimal 100.000 kg per baris.',
            'items.*.cash_amount.integer' => 'Nominal uang harus berupa angka bulat (tanpa desimal).',
            'items.*.cash_amount.min' => 'Nominal uang minimal Rp 1.',
            'items.*.cash_amount.max' => 'Nominal uang maksimal Rp 1.000.000.000 per baris.',
            'items.*.note.max' => 'Catatan maksimal 500 karakter.',
        ];
    }
}