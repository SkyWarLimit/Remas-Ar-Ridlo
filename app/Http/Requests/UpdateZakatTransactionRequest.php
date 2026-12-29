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
            'phone' => ['sometimes', 'required', 'string', 'max:30'],
            'rt_rw' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'required', 'string', 'max:500'],
            'show_on_board' => ['sometimes', 'boolean'],
            'hide_address_on_board' => ['sometimes', 'boolean'],
            'items' => ['sometimes', 'nullable', 'array', 'min:1', 'max:20'],
            'items.*.category' => ['required_with:items', Rule::enum(ZakatCategory::class)],
            'items.*.payment_medium' => ['required_with:items', Rule::enum(PaymentMedium::class)],
            'items.*.qty' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'items.*.rice_kg' => ['nullable', 'numeric', 'gt:0', 'max:100000'],
            'items.*.cash_amount' => ['nullable', 'integer', 'min:1', 'max:1000000000'],
            'items.*.note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'muzakki_name.required' => 'Nama muzakki wajib diisi.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'address.required' => 'Alamat muzakki wajib diisi.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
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
}