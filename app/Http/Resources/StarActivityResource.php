<?php

namespace App\Http\Resources;

use App\Models\StarActivity;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin StarActivity
 */
class StarActivityResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'details' => $this->details,
            'has_values' => $this->has_texts,
            'user' => $this->user?->name,
            'created_at' => $this->created_at,
        ];
    }
}
