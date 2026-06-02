<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UserSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return isAdmin();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'view_custom_allocations' => ['required', 'boolean'],
            'view_umai_portfolios' => ['required', 'boolean'],
            'send_allocation_email' => ['required', 'boolean'],
            'trading_access_enabled' => ['required', 'boolean'],
        ];
    }
}
