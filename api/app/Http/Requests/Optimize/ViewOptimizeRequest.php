<?php

namespace App\Http\Requests\Optimize;

use App\Rules\Strategy\IsUniquePlayer;
use Illuminate\Foundation\Http\FormRequest;

class ViewOptimizeRequest extends FormRequest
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
            'optimization_id' => ['required', 'string'],
        ];
    }
}
