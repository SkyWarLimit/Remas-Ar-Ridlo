<?php

namespace App\Http\Requests;

use App\Enums\PaymentMedium;
use App\Enums\ZakatCategory;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreZakatTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'period_id' => ['required', 'integer', Rule::exists('periods', 'id')],
            'ledger_ref' => ['nullable', 'string', 'max:100'],
            'muzakki_name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'rt_rw' => ['nullable', 'string', 'max:30'],
            'show_on_board' => ['sometimes', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.category' => ['required', Rule::enum(ZakatCategory::class)],
            'items.*.payment_medium' => ['required', Rule::enum(PaymentMedium::class)],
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
                $items = $this->input('items', []);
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
                                'Berat beras (kg) wajib diisi lebih dari 0 untuk medium Beras.'
                            );
                        }
                    }

                    if ($medium === PaymentMedium::Uang->value) {
                        $cash = $item['cash_amount'] ?? null;
                        if ($cash === null || $cash === '' || (int) $cash <= 0) {
                            $validator->errors()->add(
                                "items.{$index}.cash_amount",
                                'Nominal uang (Rp) wajib diisi lebih dari 0 untuk medium Uang.'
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
            'period_id.required' => 'Periode aktif wajib dipilih.',
            'muzakki_name.required' => 'Nama muzakki wajib diisi.',
            'items.required' => 'Minimal harus ada 1 rincian setoran.',
            'items.min' => 'Minimal harus ada 1 rincian setoran.',
            'items.*.category.required' => 'Kategori setoran wajib dipilih.',
            'items.*.payment_medium.required' => 'Medium pembayaran (beras/uang) wajib dipilih.',
        ];
    }
}