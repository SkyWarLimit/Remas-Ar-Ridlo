<?php

namespace App\Http\Requests;

use App\Enums\PeriodType;
use App\Enums\QurbanAnimalStatus;
use App\Enums\QurbanAnimalType;
use App\Models\QurbanAnimal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveQurbanAnimalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $code = $this->input('animal_code');
        if (is_string($code)) {
            $trimmed = mb_strtoupper(trim($code));
            $this->merge(['animal_code' => $trimmed !== '' ? $trimmed : null]);
        }

        foreach (['estimated_weight_kg', 'price_amount', 'slaughter_date'] as $nullableField) {
            if ($this->input($nullableField) === '') {
                $this->merge([$nullableField => null]);
            }
        }
    }

    public function rules(): array
    {
        /** @var QurbanAnimal|null $animal */
        $animal = $this->route('qurbanAnimal');
        $isUpdate = $animal !== null;
        $periodId = $isUpdate ? $animal->period_id : (int) $this->input('period_id');

        return [
            'period_id' => $isUpdate
                ? ['sometimes', 'integer', Rule::exists('periods', 'id')->where('type', PeriodType::IdulAdha->value)]
                : ['required', 'integer', Rule::exists('periods', 'id')->where('type', PeriodType::IdulAdha->value)],
            'animal_code' => [
                'nullable',
                'string',
                'max:40',
                'regex:/^[A-Z0-9\-_]+$/',
                Rule::unique('qurban_animals', 'animal_code')
                    ->where(fn ($query) => $query->where('period_id', $periodId))
                    ->ignore($animal?->id),
            ],
            'animal_type' => ['required', Rule::enum(QurbanAnimalType::class)],
            'label' => ['nullable', 'string', 'max:120'],
            'estimated_weight_kg' => ['nullable', 'numeric', 'min:1', 'max:2500'],
            'price_amount' => ['nullable', 'integer', 'min:0', 'max:500000000'],
            'slaughter_date' => ['nullable', 'date'],
            'status' => ['required', Rule::enum(QurbanAnimalStatus::class)],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'period_id.required' => 'Periode Idul Adha wajib dipilih.',
            'period_id.exists' => 'Hewan Qurban hanya dapat dimasukkan ke periode bertipe Idul Adha.',
            'animal_code.regex' => 'Kode hewan hanya boleh berisi huruf, angka, tanda hubung (-), atau garis bawah (_).',
            'animal_code.unique' => 'Kode hewan sudah dipakai pada periode ini (periksa juga daftar arsip jika pernah dihapus).',
            'animal_type.required' => 'Jenis hewan wajib dipilih.',
            'status.required' => 'Status hewan wajib dipilih.',
        ];
    }
}