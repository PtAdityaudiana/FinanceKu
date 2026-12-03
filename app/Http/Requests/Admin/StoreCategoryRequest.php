<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => is_string($this->input('name')) ? trim($this->input('name')) : $this->input('name'),
            'is_active' => $this->boolean('is_active'),
            'sort_order' => $this->filled('sort_order') ? (int) $this->input('sort_order') : 0,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('categories', 'name')->where(
                    fn ($query) => $query->where('type', $this->input('type')),
                ),
            ],
            'type' => ['required', Rule::in(['income', 'expense'])],
            'icon' => ['required', 'string', Rule::in(array_keys(Category::AVAILABLE_ICONS))],
            'color' => ['required', 'string', Rule::in(array_keys(Category::AVAILABLE_COLORS))],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama kategori sudah ada pada tipe transaksi yang sama.',
            'name.max' => 'Nama kategori maksimal 80 karakter.',
            'type.required' => 'Tipe kategori wajib dipilih.',
            'type.in' => 'Tipe kategori harus pemasukan atau pengeluaran.',
            'icon.required' => 'Ikon kategori wajib dipilih.',
            'icon.in' => 'Ikon yang dipilih tidak tersedia.',
            'color.required' => 'Warna kategori wajib dipilih.',
            'color.in' => 'Palet warna yang dipilih tidak tersedia.',
            'sort_order.integer' => 'Urutan harus berupa angka bulat.',
            'sort_order.min' => 'Urutan minimal 0.',
        ];
    }
}
