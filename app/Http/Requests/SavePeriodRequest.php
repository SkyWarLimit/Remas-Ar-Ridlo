<?php

namespace App\Http\Requests;

use App\Enums\PeriodType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SavePeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::enum(PeriodType::class)],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', Rule::when($this->filled('start_date'), ['after_or_equal:start_date']) ],
            'is_active' => ['sometimes', 'boolean'],
            'settings' => ['nullable', 'array'],

            // Pengaturan Ramadan (Zakat & Fidyah)
            'settings.beras_per_jiwa_kg' => ['nullable', 'numeric', 'gt:0', 'max:50'],
            'settings.uang_per_jiwa' => ['nullable', 'integer', 'min:1000', 'max:10000000'],
            'settings.fidyah_per_hari' => ['nullable', 'integer', 'min:1000', 'max:10000000'],

            // Pengaturan Idul Adha (3 varian standar terkunci)
            'settings.qurban_prices' => ['nullable', 'array'],
            'settings.qurban_prices.sapi_hitam' => ['nullable', 'array'],
            'settings.qurban_prices.sapi_hitam.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],
            'settings.qurban_prices.sapi_hitam.share_price' => ['nullable', 'integer', 'min:10000', 'max:100000000'],
            'settings.qurban_prices.sapi_coklat' => ['nullable', 'array'],
            'settings.qurban_prices.sapi_coklat.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],
            'settings.qurban_prices.sapi_coklat.share_price' => ['nullable', 'integer', 'min:10000', 'max:100000000'],
            'settings.qurban_prices.kambing' => ['nullable', 'array'],
            'settings.qurban_prices.kambing.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],

            // Varian tambahan manual (opsional, mis. Domba / Sapi Limosin)
            'settings.qurban_custom_variants' => ['nullable', 'array', 'max:20'],
            'settings.qurban_custom_variants.*.key' => ['nullable', 'string', 'max:60'],
            'settings.qurban_custom_variants.*.name' => ['required_with:settings.qurban_custom_variants', 'string', 'max:80'],
            'settings.qurban_custom_variants.*.animal_kind' => ['required_with:settings.qurban_custom_variants', 'string', Rule::in(['sapi', 'kambing', 'domba'])],
            'settings.qurban_custom_variants.*.max_shares' => ['required_with:settings.qurban_custom_variants', 'integer', 'min:1', 'max:20'],
            'settings.qurban_custom_variants.*.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],
            'settings.qurban_custom_variants.*.share_price' => ['nullable', 'integer', 'min:10000', 'max:100000000'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama periode wajib diisi.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'settings.qurban_prices.sapi_hitam.whole_price.min' => 'Harga 1 ekor Sapi Hitam minimal Rp100.000.',
            'settings.qurban_prices.sapi_coklat.whole_price.min' => 'Harga 1 ekor Sapi Coklat minimal Rp100.000.',
            'settings.qurban_prices.kambing.whole_price.min' => 'Harga 1 ekor Kambing minimal Rp100.000.',
            'settings.qurban_custom_variants.*.name.required_with' => 'Nama varian hewan tambahan wajib diisi.',
            'settings.qurban_custom_variants.*.animal_kind.required_with' => 'Jenis hewan varian tambahan wajib dipilih.',
            'settings.qurban_custom_variants.*.animal_kind.in' => 'Jenis hewan varian tambahan harus sapi, kambing, atau domba.',
            'settings.qurban_custom_variants.*.max_shares.required_with' => 'Jumlah bagian/slot varian tambahan wajib diisi.',
            'settings.qurban_prices.sapi_hitam.share_price.min' => 'Harga patungan per bagian Sapi Hitam minimal Rp10.000.',
            'settings.qurban_prices.sapi_coklat.share_price.min' => 'Harga patungan per bagian Sapi Coklat minimal Rp10.000.',
            'settings.qurban_custom_variants.*.max_shares.min' => 'Jumlah bagian/slot varian tambahan minimal 1.',
            'settings.qurban_custom_variants.*.max_shares.max' => 'Jumlah bagian/slot varian tambahan maksimal 20.',
            'settings.qurban_custom_variants.*.whole_price.min' => 'Harga 1 ekor varian tambahan minimal Rp100.000.',
            'settings.qurban_custom_variants.*.share_price.min' => 'Harga patungan per bagian varian tambahan minimal Rp10.000.',
        ];
    }
}