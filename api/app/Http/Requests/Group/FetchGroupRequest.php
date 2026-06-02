<?php

namespace App\Http\Requests\Group;

use App\Enums\PartnerCode;
use Illuminate\Foundation\Http\FormRequest;

class FetchGroupRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return hasUserSubscribed($this->group->id, PartnerCode::GROUP->value) || isGroupBelongsToUser($this->group);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            //
        ];
    }
}
