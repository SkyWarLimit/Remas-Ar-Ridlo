<?php

namespace App\Http\Requests;

use App\Enums\QurbanPaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQurbanParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('payment_amount') === '') {
            $this->merge(['payment_amount' => null]);
        }
    }

    public function rules(): array
    {
        return [
            'participant_name' => ['required', 'string', 'max:150'],
            'on_behalf_of' => ['nullable', 'string', 'max:200'],
            'phone' => ['required', 'string', 'max:30'],
            'address' => ['required', 'string', 'max:500'],
            'share_count' => ['required', 'integer', 'min:1', 'max:7'],
            'payment_amount' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'payment_status' => ['required', Rule::enum(QurbanPaymentStatus::class)],
            'show_on_board' => ['required', 'boolean'],
            'hide_address_on_board' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'participant_name.required' => 'Nama shohibul qurban wajib diisi.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'address.required' => 'Alamat wajib diisi.',
            'share_count.required' => 'Jumlah bagian wajib diisi.',
            'share_count.min' => 'Minimal 1 bagian.',
            'share_count.max' => 'Maksimal 7 bagian per hewan.',
            'payment_status.required' => 'Status pembayaran wajib dipilih.',
        ];
    }
}