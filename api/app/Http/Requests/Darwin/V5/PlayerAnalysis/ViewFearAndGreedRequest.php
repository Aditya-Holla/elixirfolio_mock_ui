<?php

namespace App\Http\Requests\Darwin\V5\PlayerAnalysis;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class ViewFearAndGreedRequest extends FormRequest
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
            'player_id' => ['required', 'integer'],
            'player_type' => ['required', 'string'],
            'chart_type' => ['required', 'string'],
            'sampling_frequency' => ['required', 'string'],
            'from_date' => [
                'bail',
                'nullable',
                'date',
                function ($attribute, $value, $fail) {
                    if ($this->filled('to_date') && Carbon::parse($value)->gt(Carbon::parse($this->input('to_date')))) {
                        $fail('The from_date must be before or equal to to_date.');
                    }
                },
            ],
            'to_date' => ['bail', 'nullable', 'date', 'after_or_equal:from_date'],
            'slippage_percentage' => ['nullable', 'numeric']
        ];
    }
}
