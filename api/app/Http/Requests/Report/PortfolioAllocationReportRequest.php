<?php

namespace App\Http\Requests\Report;

use App\Models\UserAccessibility\GroupUser;
use Illuminate\Foundation\Http\FormRequest;

class PortfolioAllocationReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return isGroupBelongsToUser($this->group);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'generate_complete_report' => ['nullable', 'boolean'],
            'amount' => ['nullable', 'numeric'],
            'cash_percentage' => ['nullable', 'numeric'],
            'hide_zero_allocation' => ['nullable', 'boolean'],
            'format' => ['nullable', 'string', 'in:csv,spreadsheet,json']
        ];
    }
}
