<?php

namespace App\Http\Requests\Admin\Automation;

use Illuminate\Foundation\Http\FormRequest;

class FetchAutomationJobLogsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return isAdmin();
    }

    public function rules(): array
    {
        return [];
    }
}
