<?php

namespace App\Http\Requests;

use App\Enums\PeriodType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'end_date' => ['nullable', 'date', Rule::when($this->filled('start_date'), ['after_or_equal:start_date'])],
            'is_active' => ['sometimes', 'boolean'],
            'settings' => ['nullable', 'array'],

            // Pengaturan Ramadan (Zakat & Fidyah)
            'settings.beras_per_jiwa_kg' => ['nullable', 'numeric', 'gt:0', 'max:50'],
            'settings.uang_per_jiwa' => ['nullable', 'integer', 'min:1000', 'max:10000000'],
            'settings.fidyah_per_hari' => ['nullable', 'integer', 'min:1000', 'max:10000000'],

            // Pengaturan Idul Adha (3 varian standar terkunci + min_dp per varian)
            'settings.qurban_prices' => ['nullable', 'array'],
            'settings.qurban_prices.sapi_hitam' => ['nullable', 'array'],
            'settings.qurban_prices.sapi_hitam.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],
            'settings.qurban_prices.sapi_hitam.share_price' => ['nullable', 'integer', 'min:10000', 'max:100000000'],
            'settings.qurban_prices.sapi_hitam.min_dp' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'settings.qurban_prices.sapi_coklat' => ['nullable', 'array'],
            'settings.qurban_prices.sapi_coklat.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],
            'settings.qurban_prices.sapi_coklat.share_price' => ['nullable', 'integer', 'min:10000', 'max:100000000'],
            'settings.qurban_prices.sapi_coklat.min_dp' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'settings.qurban_prices.kambing' => ['nullable', 'array'],
            'settings.qurban_prices.kambing.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],
            'settings.qurban_prices.kambing.min_dp' => ['nullable', 'integer', 'min:0', 'max:500000000'],

            // Varian tambahan manual (opsional, mis. Domba / Sapi Limosin)
            'settings.qurban_custom_variants' => ['nullable', 'array', 'max:20'],
            'settings.qurban_custom_variants.*.key' => ['nullable', 'string', 'max:60'],
            'settings.qurban_custom_variants.*.name' => ['required_with:settings.qurban_custom_variants', 'string', 'max:80'],
            'settings.qurban_custom_variants.*.animal_kind' => ['required_with:settings.qurban_custom_variants', 'string', Rule::in(['sapi', 'kambing', 'domba'])],
            'settings.qurban_custom_variants.*.max_shares' => ['required_with:settings.qurban_custom_variants', 'integer', 'min:1', 'max:20'],
            'settings.qurban_custom_variants.*.whole_price' => ['nullable', 'integer', 'min:100000', 'max:500000000'],
            'settings.qurban_custom_variants.*.share_price' => ['nullable', 'integer', 'min:10000', 'max:100000000'],
            'settings.qurban_custom_variants.*.min_dp' => ['nullable', 'integer', 'min:0', 'max:500000000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->input('type') !== PeriodType::IdulAdha->value) {
                    return;
                }

                $this->validateMinDpLimit(
                    $validator,
                    'settings.qurban_prices.sapi_hitam.min_dp',
                    $this->input('settings.qurban_prices.sapi_hitam.min_dp'),
                    $this->input('settings.qurban_prices.sapi_hitam.whole_price'),
                    $this->input('settings.qurban_prices.sapi_hitam.share_price'),
                    7,
                    'Sapi Hitam'
                );

                $this->validateMinDpLimit(
                    $validator,
                    'settings.qurban_prices.sapi_coklat.min_dp',
                    $this->input('settings.qurban_prices.sapi_coklat.min_dp'),
                    $this->input('settings.qurban_prices.sapi_coklat.whole_price'),
                    $this->input('settings.qurban_prices.sapi_coklat.share_price'),
                    7,
                    'Sapi Coklat'
                );

                $this->validateMinDpLimit(
                    $validator,
                    'settings.qurban_prices.kambing.min_dp',
                    $this->input('settings.qurban_prices.kambing.min_dp'),
                    $this->input('settings.qurban_prices.kambing.whole_price'),
                    null,
                    1,
                    'Kambing'
                );

                $customVariants = $this->input('settings.qurban_custom_variants', []);
                if (! is_array($customVariants)) {
                    return;
                }

                foreach ($customVariants as $idx => $variant) {
                    if (! is_array($variant)) {
                        continue;
                    }

                    $kind = (string) ($variant['animal_kind'] ?? 'sapi');
                    $maxShares = $kind === 'sapi'
                        ? max(1, min(20, (int) ($variant['max_shares'] ?? 7)))
                        : 1;
                    $variantName = trim((string) ($variant['name'] ?? '')) ?: 'varian tambahan #'.($idx + 1);

                    $this->validateMinDpLimit(
                        $validator,
                        "settings.qurban_custom_variants.{$idx}.min_dp",
                        $variant['min_dp'] ?? null,
                        $variant['whole_price'] ?? null,
                        $maxShares > 1 ? ($variant['share_price'] ?? null) : null,
                        $maxShares,
                        $variantName
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama periode wajib diisi.',
            'name.max' => 'Nama periode maksimal 150 karakter.',
            'type.required' => 'Tipe periode wajib dipilih.',
            'type.enum' => 'Tipe periode tidak valid.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.date' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
            'is_active.boolean' => 'Status aktif periode tidak valid.',
            'settings.array' => 'Format pengaturan periode tidak valid.',

            // Ramadan
            'settings.beras_per_jiwa_kg.numeric' => 'Standar beras/jiwa harus berupa angka.',
            'settings.beras_per_jiwa_kg.gt' => 'Standar beras/jiwa harus lebih dari 0 kg.',
            'settings.beras_per_jiwa_kg.max' => 'Standar beras/jiwa maksimal 50 kg.',
            'settings.uang_per_jiwa.integer' => 'Standar uang/jiwa harus berupa angka bulat.',
            'settings.uang_per_jiwa.min' => 'Standar uang/jiwa minimal Rp1.000.',
            'settings.uang_per_jiwa.max' => 'Standar uang/jiwa maksimal Rp10.000.000.',
            'settings.fidyah_per_hari.integer' => 'Standar fidyah/hari harus berupa angka bulat.',
            'settings.fidyah_per_hari.min' => 'Standar fidyah/hari minimal Rp1.000.',
            'settings.fidyah_per_hari.max' => 'Standar fidyah/hari maksimal Rp10.000.000.',

            // Sapi Hitam
            'settings.qurban_prices.sapi_hitam.whole_price.integer' => 'Harga 1 ekor Sapi Hitam harus berupa angka bulat.',
            'settings.qurban_prices.sapi_hitam.whole_price.min' => 'Harga 1 ekor Sapi Hitam minimal Rp100.000.',
            'settings.qurban_prices.sapi_hitam.whole_price.max' => 'Harga 1 ekor Sapi Hitam maksimal Rp500.000.000.',
            'settings.qurban_prices.sapi_hitam.share_price.integer' => 'Harga patungan per bagian Sapi Hitam harus berupa angka bulat.',
            'settings.qurban_prices.sapi_hitam.share_price.min' => 'Harga patungan per bagian Sapi Hitam minimal Rp10.000.',
            'settings.qurban_prices.sapi_hitam.share_price.max' => 'Harga patungan per bagian Sapi Hitam maksimal Rp100.000.000.',
            'settings.qurban_prices.sapi_hitam.min_dp.integer' => 'Minimal DP Sapi Hitam harus berupa angka bulat.',
            'settings.qurban_prices.sapi_hitam.min_dp.min' => 'Minimal DP Sapi Hitam tidak boleh negatif.',
            'settings.qurban_prices.sapi_hitam.min_dp.max' => 'Minimal DP Sapi Hitam maksimal Rp500.000.000.',

            // Sapi Coklat
            'settings.qurban_prices.sapi_coklat.whole_price.integer' => 'Harga 1 ekor Sapi Coklat harus berupa angka bulat.',
            'settings.qurban_prices.sapi_coklat.whole_price.min' => 'Harga 1 ekor Sapi Coklat minimal Rp100.000.',
            'settings.qurban_prices.sapi_coklat.whole_price.max' => 'Harga 1 ekor Sapi Coklat maksimal Rp500.000.000.',
            'settings.qurban_prices.sapi_coklat.share_price.integer' => 'Harga patungan per bagian Sapi Coklat harus berupa angka bulat.',
            'settings.qurban_prices.sapi_coklat.share_price.min' => 'Harga patungan per bagian Sapi Coklat minimal Rp10.000.',
            'settings.qurban_prices.sapi_coklat.share_price.max' => 'Harga patungan per bagian Sapi Coklat maksimal Rp100.000.000.',
            'settings.qurban_prices.sapi_coklat.min_dp.integer' => 'Minimal DP Sapi Coklat harus berupa angka bulat.',
            'settings.qurban_prices.sapi_coklat.min_dp.min' => 'Minimal DP Sapi Coklat tidak boleh negatif.',
            'settings.qurban_prices.sapi_coklat.min_dp.max' => 'Minimal DP Sapi Coklat maksimal Rp500.000.000.',

            // Kambing
            'settings.qurban_prices.kambing.whole_price.integer' => 'Harga 1 ekor Kambing harus berupa angka bulat.',
            'settings.qurban_prices.kambing.whole_price.min' => 'Harga 1 ekor Kambing minimal Rp100.000.',
            'settings.qurban_prices.kambing.whole_price.max' => 'Harga 1 ekor Kambing maksimal Rp500.000.000.',
            'settings.qurban_prices.kambing.min_dp.integer' => 'Minimal DP Kambing harus berupa angka bulat.',
            'settings.qurban_prices.kambing.min_dp.min' => 'Minimal DP Kambing tidak boleh negatif.',
            'settings.qurban_prices.kambing.min_dp.max' => 'Minimal DP Kambing maksimal Rp500.000.000.',

            // Varian tambahan
            'settings.qurban_custom_variants.array' => 'Format varian tambahan tidak valid.',
            'settings.qurban_custom_variants.max' => 'Maksimal 20 varian tambahan per periode.',
            'settings.qurban_custom_variants.*.key.max' => 'Kode varian tambahan maksimal 60 karakter.',
            'settings.qurban_custom_variants.*.name.required_with' => 'Nama varian hewan tambahan wajib diisi.',
            'settings.qurban_custom_variants.*.name.max' => 'Nama varian hewan tambahan maksimal 80 karakter.',
            'settings.qurban_custom_variants.*.animal_kind.required_with' => 'Jenis hewan varian tambahan wajib dipilih.',
            'settings.qurban_custom_variants.*.animal_kind.in' => 'Jenis hewan varian tambahan harus sapi, kambing, atau domba.',
            'settings.qurban_custom_variants.*.max_shares.required_with' => 'Jumlah bagian/slot varian tambahan wajib diisi.',
            'settings.qurban_custom_variants.*.max_shares.integer' => 'Jumlah bagian/slot varian tambahan harus berupa angka bulat.',
            'settings.qurban_custom_variants.*.max_shares.min' => 'Jumlah bagian/slot varian tambahan minimal 1.',
            'settings.qurban_custom_variants.*.max_shares.max' => 'Jumlah bagian/slot varian tambahan maksimal 20.',
            'settings.qurban_custom_variants.*.whole_price.integer' => 'Harga 1 ekor varian tambahan harus berupa angka bulat.',
            'settings.qurban_custom_variants.*.whole_price.min' => 'Harga 1 ekor varian tambahan minimal Rp100.000.',
            'settings.qurban_custom_variants.*.whole_price.max' => 'Harga 1 ekor varian tambahan maksimal Rp500.000.000.',
            'settings.qurban_custom_variants.*.share_price.integer' => 'Harga patungan per bagian varian tambahan harus berupa angka bulat.',
            'settings.qurban_custom_variants.*.share_price.min' => 'Harga patungan per bagian varian tambahan minimal Rp10.000.',
            'settings.qurban_custom_variants.*.share_price.max' => 'Harga patungan per bagian varian tambahan maksimal Rp100.000.000.',
            'settings.qurban_custom_variants.*.min_dp.integer' => 'Minimal DP varian tambahan harus berupa angka bulat.',
            'settings.qurban_custom_variants.*.min_dp.min' => 'Minimal DP varian tambahan tidak boleh negatif.',
            'settings.qurban_custom_variants.*.min_dp.max' => 'Minimal DP varian tambahan maksimal Rp500.000.000.',
        ];
    }

    private function validateMinDpLimit(
        Validator $validator,
        string $errorKey,
        mixed $minDpRaw,
        mixed $wholePriceRaw,
        mixed $sharePriceRaw,
        int $maxShares,
        string $label
    ): void {
        if ($validator->errors()->has($errorKey) || $minDpRaw === null || $minDpRaw === '' || ! is_numeric($minDpRaw)) {
            return;
        }

        $minDp = (int) $minDpRaw;
        $unitPrice = null;

        if ($maxShares > 1) {
            if ($sharePriceRaw !== null && $sharePriceRaw !== '' && is_numeric($sharePriceRaw)) {
                $unitPrice = (int) $sharePriceRaw;
            } elseif ($wholePriceRaw !== null && $wholePriceRaw !== '' && is_numeric($wholePriceRaw)) {
                $unitPrice = (int) round(((int) $wholePriceRaw) / $maxShares);
            }
        } elseif ($wholePriceRaw !== null && $wholePriceRaw !== '' && is_numeric($wholePriceRaw)) {
            $unitPrice = (int) $wholePriceRaw;
        }

        if ($unitPrice !== null && $unitPrice > 0 && $minDp > $unitPrice) {
            $unitLabel = $maxShares > 1 ? 'bagian' : 'ekor';
            $formatted = 'Rp'.number_format($unitPrice, 0, ',', '.');
            $validator->errors()->add(
                $errorKey,
                "Minimal DP {$label} tidak boleh melebihi harga per {$unitLabel} ({$formatted})."
            );
        }
    }
}