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
        return [
            'status' => ['required', Rule::enum(StarStatus::class)],
            'comment' => ['nullable', 'string', 'max:2000', 'prohibited_unless:status,'.StarStatus::Draft->value],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['comment.prohibited_unless' => __('A comment can only explain a return to draft.')];
    }

    public function status(): StarStatus
    {
        return StarStatus::from($this->string('status')->toString());
    }

    public function comment(): ?string
    {
        return $this->filled('comment') ? $this->string('comment')->toString() : null;
    }
}
