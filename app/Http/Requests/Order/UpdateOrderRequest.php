<?php

namespace App\Http\Requests\Order;

use App\Models\Food;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => ['sometimes', 'integer', 'exists:users,id'],
            'items' => ['sometimes', 'array', 'min:1'],
            'items.*.food_id' => ['required', 'integer', 'exists:foods,id', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100'],
            'status' => ['sometimes', 'string', 'in:pending,preparing,ready,completed,cancelled'],
        ];
    }

    /**
     * Replacement items must be available as well.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function ($validator) {
                if (! $this->has('items')) {
                    return;
                }

                $foodIds = collect($this->input('items', []))->pluck('food_id')->filter();

                if ($foodIds->isEmpty()) {
                    return;
                }

                $unavailable = Food::whereIn('id', $foodIds)
                    ->where('available', false)
                    ->pluck('name');

                if ($unavailable->isNotEmpty()) {
                    $validator->errors()->add(
                        'items',
                        'The following foods are not available: '.$unavailable->implode(', ').'.'
                    );
                }
            },
        ];
    }
}
