<?php

namespace App\Http\Requests\Stars;

/**
 * Apart from the shared filters, so that the API does not get this one.
 */
class ListDashboardStarsRequest extends ListStarsRequest
{
    public function rules(): array
    {
        return [...parent::rules(), 'scheduled' => ['nullable', 'boolean']];
    }

    public function onlyScheduled(): bool
    {
        return $this->boolean('scheduled');
    }
}
