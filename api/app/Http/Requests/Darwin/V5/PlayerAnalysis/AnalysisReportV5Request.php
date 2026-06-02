<?php

namespace App\Http\Requests\Darwin\V5\PlayerAnalysis;

use Illuminate\Foundation\Http\FormRequest;

class AnalysisReportV5Request extends FormRequest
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
            'report_type' => ['required', 'string'],
            'report_configuration' => ['nullable', 'array'],
            'report_data' => ['nullable', 'array'],
        ];
    }
}
