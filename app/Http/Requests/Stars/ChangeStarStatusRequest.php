<?php

namespace App\Http\Requests\Stars;

use App\Enums\StarStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeStarStatusRequest extends FormRequest
{
    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(StarStatus::class)]];
    }

    public function status(): StarStatus
    {
        return StarStatus::from($this->string('status')->toString());
    }
}
