<?php

namespace App\Http\Requests\Stars;

use Illuminate\Support\Carbon;

/**
 * For decisions made on a page of the dashboard: "seen" is the "updated_at" of the profile that it showed.
 */
trait KnowsVersionSeen
{
    /**
     * @return list<string>
     */
    private function seenRules(): array
    {
        return ['nullable', 'string', 'date_format:Y-m-d\TH:i:s.u\Z'];
    }

    public function seen(): ?Carbon
    {
        return $this->filled('seen') ? Carbon::parse($this->string('seen')->toString()) : null;
    }
}
