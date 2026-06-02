<?php

namespace App\Http\Requests\Optimize;

use Carbon\Carbon;
use Illuminate\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class OptimizeEntityDetailsRequest extends FormRequest
{
    public function withValidator(Validator $validator): void
    {
        $validator->after(function ($validator) {
            $fromDate = $this->filled('from_date');
            $toDate = $this->filled('to_date');
            $date = $this->filled('date');

            if ($date && ($fromDate || $toDate)) {
                $validator->errors()->add(
                    'date',
                    'The date field cannot be used together with from_date or to_date.'
                );
                return;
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
            'optimization_id' => ['required', 'string'],
            'type' => ['required', 'string'],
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
            'date' => ['bail', 'nullable', 'date'],
        ];
    }
}
