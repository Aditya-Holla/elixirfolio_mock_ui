<?php

namespace App\Http\Requests\Darwin\V5\Optimize;

use App\Rules\Strategy\IsUniquePlayer;
use Illuminate\Foundation\Http\FormRequest;

class ChaosMonkeyAnalysisV5Request extends FormRequest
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
            'configuration' => ['required', 'array'],
            'players' => ['required', 'array'],
            'riskLevel' => ['required', 'string'],
            'iterations' => ['required', 'integer'],
        ];
    }
}
