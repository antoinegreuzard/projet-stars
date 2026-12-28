<?php

namespace App\Http\Requests\Stars;

/**
 * Apart from the shared rules, so that the API does not get this field.
 */
class ChangeDashboardStarStatusRequest extends ChangeStarStatusRequest
{
    use KnowsVersionSeen;

    public function rules(): array
    {
        return [...parent::rules(), 'seen' => $this->seenRules()];
    }
}
