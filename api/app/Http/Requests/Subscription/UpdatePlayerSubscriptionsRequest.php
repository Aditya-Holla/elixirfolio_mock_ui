<?php

namespace App\Http\Requests\Subscription;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePlayerSubscriptionsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return isPlayerSubscriptionAccessible($this->user);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'subscriptions' => ['present', 'array'],
            'subscriptions.*.player_id' => ['required_with:subscriptions', 'integer'],
            'subscriptions.*.player_type' => ['required_with:subscriptions', 'string'],
            'configuration.amount' => ['nullable', 'numeric'],
            'configuration.cash_percentage' => ['nullable', 'numeric'],
        ];
    }
}
