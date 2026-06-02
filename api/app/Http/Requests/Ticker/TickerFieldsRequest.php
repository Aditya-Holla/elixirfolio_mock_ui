<?php

namespace App\Http\Requests\Ticker;

use Illuminate\Foundation\Http\FormRequest;

class TickerFieldsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'symbols' => ['required', 'array', 'min:1'],
            'symbols.*' => ['required', 'string'],
        ];
    }
}
