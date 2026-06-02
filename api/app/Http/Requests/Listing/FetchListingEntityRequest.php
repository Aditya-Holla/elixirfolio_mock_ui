<?php

namespace App\Http\Requests\Listing;

use App\Enums\PartnerCode;
use Illuminate\Foundation\Http\FormRequest;

class FetchListingEntityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return isEntityListingAccessible($this->id, request()->input('entity_type'), null);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'entity_type' => ['required', 'string', 'in:' . implode(',', PartnerCode::values())],
            'include' => ['nullable', 'string'],
        ];
    }
}
