<?php

namespace App\Http\Requests\Optimize;

use Illuminate\Foundation\Http\FormRequest;

class OptimizeDarwinPortfolioGroupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return hasUserSubscribed(request()->input('entity_id'), request()->input('entity_type'));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }
}
