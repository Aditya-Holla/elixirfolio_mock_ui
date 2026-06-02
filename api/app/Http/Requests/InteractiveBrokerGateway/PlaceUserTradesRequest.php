<?php

namespace App\Http\Requests\InteractiveBrokerGateway;

use Illuminate\Foundation\Http\FormRequest;

class PlaceUserTradesRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->user()->id === $this->connection->user_id;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'trades' => ['required','array','min:1'],
            'trades.*.ticker_symbol' => ['required', 'string'],
            'trades.*.action' => ['required','string','in:BUY,SELL'],
            'trades.*.quantity' => ['required','integer','min:1'],
        ];
    }
}
