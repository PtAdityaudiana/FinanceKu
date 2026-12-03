<?php

namespace App\Http\Requests\Transaction;

use App\Models\Transaction;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class UpdateTransactionRequest extends StoreTransactionRequest
{
    /**
     * Get the validation rules that apply to the request.
     * Allows keeping an already-assigned category even if it was later deactivated by an admin.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        /** @var Transaction|null $transaction */
        $transaction = $this->route('transaction');
        $currentCategoryId = $transaction?->category_id;

        $rules['category_id'] = [
            'required',
            'integer',
            Rule::exists('categories', 'id')->where(
                fn ($query) => $query
                    ->where('type', $this->input('type'))
                    ->where(function ($subQuery) use ($currentCategoryId): void {
                        $subQuery->where('is_active', true);

                        if ($currentCategoryId !== null) {
                            $subQuery->orWhere('id', $currentCategoryId);
                        }
                    }),
            ),
        ];

        return $rules;
    }
}
