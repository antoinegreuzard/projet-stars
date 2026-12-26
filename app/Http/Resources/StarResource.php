<?php

namespace App\Http\Resources;

use App\Models\Star;
use App\Support\StarImages;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use OpenApi\Attributes as OA;

/**
 * @property Star $resource
 *
 * @mixin Star
 */
#[OA\Schema(
    schema: 'Star',
    properties: [
        new OA\Property(property: 'id', type: 'integer'),
        new OA\Property(property: 'slug', type: 'string', example: 'nora-valmont'),
        new OA\Property(property: 'first_name', type: 'string', example: 'Nora'),
        new OA\Property(property: 'name', type: 'string', example: 'Valmont'),
        new OA\Property(property: 'category', type: 'string', enum: ['film', 'music', 'sport', 'stage', 'television', 'other']),
        new OA\Property(property: 'status', type: 'string', enum: ['draft', 'in_review', 'published']),
        new OA\Property(property: 'description', description: 'Biography in English', type: 'string', nullable: true),
        new OA\Property(property: 'description_fr', description: 'Biography in French', type: 'string', nullable: true),
        new OA\Property(property: 'image', type: 'string', format: 'uri', nullable: true),
        new OA\Property(property: 'published_at', type: 'string', format: 'date-time', nullable: true),
        new OA\Property(property: 'updated_at', type: 'string', format: 'date-time'),
    ],
    type: 'object'
)]
class StarResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'first_name' => $this->first_name,
            'name' => $this->name,
            'category' => $this->category,
            'status' => $this->status,
            'description' => $this->description,
            'description_fr' => $this->description_fr,
            'image' => app(StarImages::class)->url($this->resource),
            'published_at' => $this->published_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
