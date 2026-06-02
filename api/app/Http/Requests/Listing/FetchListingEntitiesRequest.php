<?php

namespace App\Http\Requests\Listing;

use Illuminate\Foundation\Http\FormRequest;

class FetchListingEntitiesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'include' => ['nullable', 'string'],
            'filter' => ['nullable', 'array'],
            'filter.term' => ['nullable', 'string'],
            'sort' => ['nullable', 'string'],
            'per_page' => ['nullable', 'string'],
            'page' => ['nullable', 'string'],
        ];
    }
}
