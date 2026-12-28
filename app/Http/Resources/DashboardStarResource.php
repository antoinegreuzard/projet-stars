<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/**
 * For the author and the editors. These fields are neither in the API nor on the public pages.
 */
class DashboardStarResource extends StarResource
{
    public function toArray(Request $request): array
    {
        return [...parent::toArray($request), 'scheduled_for' => $this->scheduled_for, 'version' => $this->version()];
    }
}
