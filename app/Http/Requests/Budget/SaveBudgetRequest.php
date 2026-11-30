<?php

namespace App\Http\Requests\Budget;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class SaveBudgetRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $sanitized = [];

        foreach (['monthly_amount', 'weekly_amount', 'daily_amount'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $trimmed = trim($value);
                $sanitized[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        $sanitized['is_dynamic_daily'] = $this->boolean('is_dynamic_daily');

        if ($this->input('cycle_start_day') === null || $this->input('cycle_start_day') === '') {
            $sanitized['cycle_start_day'] = 1;
        }

        $this->merge($sanitized);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'monthly_amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'weekly_amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'daily_amount' => ['nullable', 'numeric', 'gt:0', 'max:9999999999999.99'],
            'is_dynamic_daily' => ['boolean'],
            'cycle_start_day' => ['integer', 'min:1', 'max:31'],
        ];
    }

    /**
     * Configure cross-field validation after base rules.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->boolean('is_dynamic_daily') && $this->input('monthly_amount') === null) {
                    $validator->errors()->add(
                        'monthly_amount',
                        'Budget bulanan wajib diisi untuk mengaktifkan Mode Budget Harian Dinamis.',
                    );
                }
            },
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'monthly_amount.numeric' => 'Nominal budget bulanan harus berupa angka.',
            'monthly_amount.gt' => 'Nominal budget bulanan harus lebih dari 0.',
            'monthly_amount.max' => 'Nominal budget bulanan melebihi batas maksimum.',
            'weekly_amount.numeric' => 'Nominal budget mingguan harus berupa angka.',
            'weekly_amount.gt' => 'Nominal budget mingguan harus lebih dari 0.',
            'weekly_amount.max' => 'Nominal budget mingguan melebihi batas maksimum.',
            'daily_amount.numeric' => 'Nominal budget harian harus berupa angka.',
            'daily_amount.gt' => 'Nominal budget harian harus lebih dari 0.',
            'daily_amount.max' => 'Nominal budget harian melebihi batas maksimum.',
            'cycle_start_day.integer' => 'Tanggal mulai siklus harus berupa angka.',
            'cycle_start_day.min' => 'Tanggal mulai siklus minimal tanggal 1.',
            'cycle_start_day.max' => 'Tanggal mulai siklus maksimal tanggal 31.',
        ];
    }
}
