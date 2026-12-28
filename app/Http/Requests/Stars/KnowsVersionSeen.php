<?php

namespace App\Http\Requests\Stars;

/**
 * For decisions made on a page of the dashboard: "seen" is the version of the profile that it showed.
 */
trait KnowsVersionSeen
{
    /**
     * @return list<string>
     */
    private function seenRules(): array
    {
        return ['nullable', 'string', 'max:64'];
    }

    public function seen(): ?string
    {
        return $this->filled('seen') ? $this->string('seen')->toString() : null;
    }
}
