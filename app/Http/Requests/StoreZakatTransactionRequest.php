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

    protected function prepareForValidation(): void
    {
        $merges = [];

        if ($this->has('show_on_board')) {
            $parsed = filter_var($this->input('show_on_board'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $merges['show_on_board'] = $parsed ?? $this->input('show_on_board');
        }

        if ($this->has('hide_address_on_board')) {
            $parsed = filter_var($this->input('hide_address_on_board'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $merges['hide_address_on_board'] = $parsed ?? $this->input('hide_address_on_board');
        }

        if ($merges !== []) {
            $this->merge($merges);
        }
    }

    public function rules(): array
    {
        return [
            'period_id' => ['required', 'integer', Rule::exists('periods', 'id')],
            'ledger_ref' => ['nullable', 'string', 'max:100'],
            'muzakki_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'rt_rw' => ['nullable', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'show_on_board' => ['sometimes', 'boolean'],
            'hide_address_on_board' => ['sometimes', 'boolean'],
            'payment_proof' => ['nullable', 'file', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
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
                // Validasi jumlah digit WhatsApp agar sinkron dengan LookupZakatRequest (8–15 digit)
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

                $items = $this->input('items', []);
                if (! is_array($items)) {
                    return;
                }

                $hasCashItem = false;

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
                        $hasCashItem = true;
                        $cash = $item['cash_amount'] ?? null;
                        if ($cash === null || $cash === '' || (int) $cash <= 0) {
                            $validator->errors()->add(
                                "items.{$index}.cash_amount",
                                'Nominal uang (Rp) wajib diisi lebih dari 0 untuk medium Uang.'
                            );
                        }
                    }
                }

                if (
                    $this->routeIs('public.zakat.store')
                    && $hasCashItem
                    && ! $this->hasFile('payment_proof')
                    && ! $validator->errors()->has('payment_proof')
                ) {
                    $validator->errors()->add(
                        'payment_proof',
                        'Bukti pembayaran wajib diunggah jika terdapat setoran berupa uang.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.required' => 'Periode aktif wajib dipilih.',
            'period_id.exists' => 'Periode yang dipilih tidak ditemukan.',
            'ledger_ref.max' => 'Referensi buku maksimal 100 karakter.',
            'muzakki_name.required' => 'Nama muzakki wajib diisi.',
            'muzakki_name.max' => 'Nama muzakki maksimal 150 karakter.',
            'phone.required' => 'No. WhatsApp / HP wajib diisi.',
            'phone.max' => 'No. WhatsApp / HP maksimal 30 karakter.',
            'rt_rw.max' => 'RT/RW maksimal 30 karakter.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'address.max' => 'Alamat lengkap maksimal 500 karakter.',
            'payment_proof.image' => 'Bukti pembayaran harus berupa file gambar yang valid.',
            'payment_proof.mimes' => 'Format bukti pembayaran harus PNG, JPG, JPEG, atau WebP.',
            'payment_proof.max' => 'Ukuran maksimal bukti pembayaran adalah 2 MB.',
            'items.required' => 'Minimal harus ada 1 rincian setoran.',
            'items.min' => 'Minimal harus ada 1 rincian setoran.',
            'items.max' => 'Maksimal 20 baris rincian setoran per transaksi.',
            'items.*.category.required' => 'Kategori setoran wajib dipilih.',
            'items.*.category.enum' => 'Kategori setoran tidak valid.',
            'items.*.payment_medium.required' => 'Medium pembayaran (beras/uang) wajib dipilih.',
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