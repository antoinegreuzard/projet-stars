<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Rules\CurrentPassword;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(#[CurrentUser] User $user): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user),
            ],
            // The address receives the password reset links: an open session is not enough to change it.
            'current_password' => $this->input('email') === $user->email
                ? ['exclude']
                : ['required', new CurrentPassword($user)],
        ];
    }
}
