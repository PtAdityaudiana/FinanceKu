<?php

namespace App\Http\Requests\Admin;

use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateCategoryRequest extends StoreCategoryRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Category $category */
        $category = $this->route('category');
        $rules = parent::rules();

        $rules['name'] = [
            'required',
            'string',
            'max:80',
            Rule::unique('categories', 'name')
                ->ignore($category->id)
                ->where(fn ($query) => $query->where('type', $this->input('type'))),
        ];

        return $rules;
    }

    /**
     * Prevent changing category type if it already has recorded transactions.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var Category $category */
            $category = $this->route('category');

            if ($this->input('type') !== $category->type && $category->transactions()->exists()) {
                $validator->errors()->add(
                    'type',
                    'Tipe kategori tidak dapat diubah karena sudah memiliki transaksi tercatat.',
                );
            }
        });
    }
}
