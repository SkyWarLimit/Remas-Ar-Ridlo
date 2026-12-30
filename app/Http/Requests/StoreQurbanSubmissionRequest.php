<?php

namespace App\Http\Requests;

use App\Enums\QurbanPaymentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreQurbanSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $merges = [];

        if ($this->has('same_address')) {
            $parsed = filter_var($this->input('same_address'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $merges['same_address'] = $parsed ?? $this->input('same_address');
        }

        if ($this->has('auto_verify')) {
            $parsed = filter_var($this->input('auto_verify'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            $merges['auto_verify'] = $parsed ?? $this->input('auto_verify');
        }

        $items = $this->input('items');
        if (is_array($items)) {
            $normalizedItems = [];
            foreach ($items as $key => $item) {
                if (! is_array($item)) {
                    $normalizedItems[$key] = $item;
                    continue;
                }

                if (array_key_exists('show_on_board', $item)) {
                    $parsed = filter_var($item['show_on_board'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    $item['show_on_board'] = $parsed ?? $item['show_on_board'];
                }

                if (array_key_exists('hide_address_on_board', $item)) {
                    $parsed = filter_var($item['hide_address_on_board'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    $item['hide_address_on_board'] = $parsed ?? $item['hide_address_on_board'];
                }

                $normalizedItems[$key] = $item;
            }
            $merges['items'] = $normalizedItems;
        }

        if ($merges !== []) {
            $this->merge($merges);
        }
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
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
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

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                // Validasi jumlah digit WhatsApp agar sinkron dengan StoreZakatTransactionRequest (8–15 digit)
                $rawPhone = (string) $this->input('contact_phone', '');
                if ($rawPhone !== '' && ! $validator->errors()->has('contact_phone')) {
                    $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';
                    if (strlen($digits) < 8 || strlen($digits) > 15) {
                        $validator->errors()->add(
                            'contact_phone',
                            'No. WhatsApp penanggung jawab tidak valid. Masukkan 8 sampai 15 digit angka (contoh: 081234567890).'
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

            'variant_key.required' => 'Pilih varian hewan qurban terlebih dahulu.',
            'variant_key.string' => 'Varian hewan qurban tidak valid.',
            'variant_key.max' => 'Kode varian hewan qurban maksimal 60 karakter.',

            'registration_mode.required' => 'Pilih jenis pendaftaran (patungan atau 1 ekor utuh).',
            'registration_mode.in' => 'Jenis pendaftaran harus patungan atau 1 ekor utuh.',

            'target_animal_id.integer' => 'Pilihan hewan tujuan tidak valid.',
            'target_animal_id.exists' => 'Hewan tujuan yang dipilih tidak ditemukan.',

            'contact_name.required' => 'Nama penanggung jawab wajib diisi.',
            'contact_name.string' => 'Nama penanggung jawab harus berupa teks.',
            'contact_name.max' => 'Nama penanggung jawab maksimal 150 karakter.',

            'contact_phone.required' => 'Nomor WhatsApp penanggung jawab wajib diisi.',
            'contact_phone.string' => 'Nomor WhatsApp penanggung jawab harus berupa teks.',
            'contact_phone.max' => 'Nomor WhatsApp penanggung jawab maksimal 30 karakter.',
            'contact_phone.regex' => 'Format nomor WhatsApp tidak valid. Gunakan angka, spasi, +, -, atau tanda kurung.',

            'same_address.required' => 'Pilihan kesamaan alamat wajib ditentukan.',
            'same_address.boolean' => 'Pilihan kesamaan alamat tidak valid.',

            'primary_address.required' => 'Alamat utama wajib diisi.',
            'primary_address.string' => 'Alamat utama harus berupa teks.',
            'primary_address.max' => 'Alamat utama maksimal 500 karakter.',

            'items.required' => 'Minimal isi 1 nama shohibul qurban.',
            'items.array' => 'Format daftar shohibul qurban tidak valid.',
            'items.min' => 'Minimal isi 1 nama shohibul qurban.',
            'items.max' => 'Maksimal 7 nama shohibul qurban dalam satu pengajuan.',
            'items.*.participant_name.required' => 'Nama shohibul qurban wajib diisi.',
            'items.*.participant_name.string' => 'Nama shohibul qurban harus berupa teks.',
            'items.*.participant_name.max' => 'Nama shohibul qurban maksimal 150 karakter.',
            'items.*.on_behalf_of.string' => 'Isian atas nama harus berupa teks.',
            'items.*.on_behalf_of.max' => 'Isian atas nama maksimal 200 karakter.',
            'items.*.address.required_if' => 'Alamat wajib diisi untuk setiap peserta jika opsi alamat sama dimatikan.',
            'items.*.address.string' => 'Alamat peserta harus berupa teks.',
            'items.*.address.max' => 'Alamat peserta maksimal 500 karakter.',
            'items.*.share_count.integer' => 'Jumlah bagian harus berupa bilangan bulat.',
            'items.*.share_count.min' => 'Jumlah bagian minimal 1.',
            'items.*.share_count.max' => 'Jumlah bagian maksimal 7.',
            'items.*.show_on_board.boolean' => 'Pilihan tampil di papan publik tidak valid.',
            'items.*.hide_address_on_board.boolean' => 'Pilihan sembunyikan alamat tidak valid.',

            'payment_plan.required' => 'Pilih skema pembayaran (DP, Lunas, atau Bayar di Tempat).',
            'payment_plan.in' => 'Skema pembayaran tidak valid.',
            'payment_method.in' => 'Metode pembayaran tidak valid.',

            'declared_payment_amount.integer' => 'Nominal pembayaran harus berupa angka bulat.',
            'declared_payment_amount.min' => 'Nominal pembayaran tidak boleh negatif.',
            'declared_payment_amount.max' => 'Nominal pembayaran maksimal Rp500.000.000.',

            'payment_proof.file' => 'Bukti pembayaran harus berupa file yang valid.',
            'payment_proof.mimes' => 'Bukti pembayaran harus berformat JPG, PNG, WebP, atau PDF.',
            'payment_proof.max' => 'Ukuran maksimal bukti pembayaran adalah 4 MB.',

            'notes.string' => 'Catatan harus berupa teks.',
            'notes.max' => 'Catatan maksimal 1.000 karakter.',

            'auto_verify.prohibited' => 'Opsi verifikasi otomatis hanya tersedia untuk input pengurus.',
            'auto_verify.boolean' => 'Opsi verifikasi otomatis tidak valid.',
            'allocation_mode.prohibited' => 'Mode alokasi hanya tersedia untuk input pengurus.',
            'allocation_mode.in' => 'Mode alokasi tidak valid.',
            'payment_status.prohibited' => 'Status pembayaran hanya tersedia untuk input pengurus.',
            'payment_status.enum' => 'Status pembayaran tidak valid.',
            'animal_label.prohibited' => 'Label hewan hanya tersedia untuk input pengurus.',
            'animal_label.max' => 'Label hewan maksimal 120 karakter.',
            'slaughter_date.prohibited' => 'Tanggal penyembelihan hanya tersedia untuk input pengurus.',
            'slaughter_date.date' => 'Format tanggal penyembelihan tidak valid.',
        ];
    }
}