<?php

namespace App\Http\Requests\PlayerAnalysis;

use Illuminate\Foundation\Http\FormRequest;

class PlayerAnalysisRequest extends FormRequest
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
            'period' => ['nullable', 'integer'],
            'chart_type' => ['nullable', 'string'],
            'sampling_frequency' => ['nullable', 'string'],
            'analysis_type' => ['required', 'string'],
        ];
    }
}
