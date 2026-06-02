<?php

namespace App\Http\Requests\Optimize;

use Illuminate\Foundation\Http\FormRequest;

class OptimizeEntityRequest extends FormRequest
{
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            $hasId = !is_null($this->input('id'));
            $hasShareLink = !is_null($this->input('share_link'));
            $hasType = !is_null($this->input('type'));

            if ($hasShareLink && ($hasId || $hasType)) {
                $validator->errors()->add('request', 'Either provide share_link OR both id and type, not both options.');
            }

            if ($hasId && !$hasType) {
                $validator->errors()->add('type', 'The type field is required when id is provided.');
            }

            if (!$hasId && $hasType) {
                $validator->errors()->add('id', 'The id field is required when type is provided.');
            }

            if (!$hasId && !$hasShareLink && !$hasType) {
                $validator->errors()->add('request', 'Either share_link or both id and type must be provided.');
            }
        });
    }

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
            'id' => ['bail', 'nullable', 'integer'],
            'share_link' => ['bail', 'nullable', 'string'],
            'type' => ['bail', 'nullable', 'string']
        ];
    }
}
