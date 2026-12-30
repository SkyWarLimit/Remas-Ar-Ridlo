<?php

namespace App\Http\Requests;

use App\Enums\QurbanPaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreQurbanSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $isWalkIn = $this->routeIs('qurban.submissions.store');

        return [
            'period_id' => [$isWalkIn ? 'required' : 'nullable', 'integer', 'exists:periods,id'],
            'variant_key' => ['required', 'string', 'max:60'],
            'registration_mode' => ['required', Rule::in(['patungan', 'whole'])],
            'target_animal_id' => ['nullable', 'integer', 'exists:qurban_animals,id'],

            'contact_name' => ['required', 'string', 'max:150'],
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]{8,30}$/'],
            'same_address' => ['required', 'boolean'],
            'primary_address' => ['required', 'string', 'max:500'],

            'items' => ['required', 'array', 'min:1', 'max:7'],
            'items.*.participant_name' => ['required', 'string', 'max:150'],
            'items.*.on_behalf_of' => ['nullable', 'string', 'max:200'],
            'items.*.address' => ['required_if:same_address,false,0', 'nullable', 'string', 'max:500'],
            'items.*.share_count' => ['nullable', 'integer', 'min:1', 'max:7'],
            'items.*.show_on_board' => ['nullable', 'boolean'],
            'items.*.hide_address_on_board' => ['nullable', 'boolean'],

            'payment_plan' => ['required', Rule::in(['dp', 'full', 'on_site'])],
            'payment_method' => ['nullable', Rule::in(['transfer', 'on_site'])],
            'declared_payment_amount' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'payment_proof' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],

            // Khusus walk-in pengurus
            'auto_verify' => [$isWalkIn ? 'sometimes' : 'prohibited', 'boolean'],
            'allocation_mode' => [$isWalkIn ? 'sometimes' : 'prohibited', Rule::in(['auto', 'existing', 'new'])],
            'payment_status' => [$isWalkIn ? 'sometimes' : 'prohibited', 'nullable', Rule::enum(QurbanPaymentStatus::class)],
            'animal_label' => [$isWalkIn ? 'sometimes' : 'prohibited', 'nullable', 'string', 'max:120'],
            'slaughter_date' => [$isWalkIn ? 'sometimes' : 'prohibited', 'nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'variant_key.required' => 'Pilih varian hewan qurban terlebih dahulu.',
            'registration_mode.required' => 'Pilih jenis pendaftaran (patungan atau 1 ekor utuh).',
            'contact_name.required' => 'Nama penanggung jawab wajib diisi.',
            'contact_phone.required' => 'Nomor WhatsApp penanggung jawab wajib diisi.',
            'contact_phone.regex' => 'Format nomor WhatsApp tidak valid.',
            'primary_address.required' => 'Alamat utama wajib diisi.',
            'items.required' => 'Minimal isi 1 nama shohibul qurban.',
            'items.min' => 'Minimal isi 1 nama shohibul qurban.',
            'items.max' => 'Maksimal 7 nama shohibul qurban dalam satu pengajuan.',
            'items.*.participant_name.required' => 'Nama shohibul qurban wajib diisi.',
            'items.*.address.required_if' => 'Alamat wajib diisi untuk setiap peserta jika opsi alamat sama dimatikan.',
            'payment_plan.required' => 'Pilih skema pembayaran (DP, Lunas, atau Bayar di Tempat).',
            'payment_proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, WebP, atau PDF.',
            'payment_proof.max' => 'Ukuran maksimal bukti pembayaran adalah 4 MB.',
        ];
    }
}