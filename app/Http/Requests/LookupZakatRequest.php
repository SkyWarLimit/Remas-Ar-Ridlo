<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class LookupZakatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $rawCode = (string) $this->input('code', '');
        $normalizedCode = mb_strtoupper(trim($rawCode));

        $rawPhone = (string) $this->input('phone_verify', '');
        $digitsOnly = preg_replace('/\D+/', '', $rawPhone) ?? '';

        $this->merge([
            'code' => $normalizedCode,
            'phone_verify' => $digitsOnly,
        ]);
    }

    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:40'],
            'phone_verify' => ['required', 'string', 'min:4', 'max:20'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $code = (string) $this->input('code', '');
                $isRef = preg_match('/^REF[\s\-]*0*(\d+)$/', $code) === 1;
                $isReceipt = preg_match('/^ZKT-\d{4}-\d{4,}$/', $code) === 1;

                if (! $isRef && ! $isReceipt) {
                    $validator->errors()->add(
                        'code',
                        'Format kode tidak dikenali. Gunakan format REF-0001 atau ZKT-2027-0001.'
                    );
                }

                $digits = (string) $this->input('phone_verify', '');
                if (strlen($digits) > 4 && strlen($digits) < 8) {
                    $validator->errors()->add(
                        'phone_verify',
                        'Masukkan tepat 4 digit terakhir atau nomor WhatsApp lengkap saat mendaftar.'
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'code.required' => 'Kode referensi atau nomor kuitansi wajib diisi.',
            'phone_verify.required' => '4 digit terakhir atau nomor WhatsApp lengkap wajib diisi.',
            'phone_verify.min' => 'Masukkan minimal 4 digit angka dari nomor WhatsApp yang didaftarkan.',
            'phone_verify.max' => 'Nomor WhatsApp terlalu panjang.',
        ];
    }
}