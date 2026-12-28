<?php

namespace App\Support;

use App\Models\Star;

/**
 * Describes a profile to search engines, with the vocabulary of schema.org. A "Person" may be fictional there.
 */
final readonly class StructuredData
{
    public function __construct(private StarImages $images) {}

    /**
     * @return array<string, mixed>
     */
    public function profile(Star $star): array
    {
        $address = route('stars.show', $star);

        return [
            '@context' => 'https://schema.org',
            '@type' => 'ProfilePage',
            'url' => $address,
            'dateCreated' => $star->published_at?->toAtomString(),
            'dateModified' => $star->updated_at?->toAtomString(),
            'mainEntity' => array_filter([
                '@type' => 'Person',
                'name' => $star->full_name,
                'givenName' => $star->first_name,
                'familyName' => $star->name,
                'url' => $address,
                'description' => $this->biography($star),
                'image' => $this->images->url($star),
            ]),
        ];
    }

    /**
     * The biography in the visitor's language, or else the one that exists, as on the page.
     */
    private function biography(Star $star): ?string
    {
        return app()->getLocale() === 'fr'
            ? ($star->description_fr ?: $star->description)
            : ($star->description ?: $star->description_fr);
    }
}
