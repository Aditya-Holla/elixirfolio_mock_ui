<?php

namespace App\Http\Requests\GroupEntity;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGroupEntitiesRequest extends FormRequest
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
            'entities' => ['present', 'array'],
            'entities.*.entity_id' => ['required_with:entities', 'integer'],
            'entities.*.entity_type' => ['required_with:entities', 'string'],
        ];
    }
}
