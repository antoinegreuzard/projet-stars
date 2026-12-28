<?php

namespace App\Data;

use JsonSerializable;

/**
 * What an edit did to one field of a profile. An empty value is null.
 */
final readonly class FieldChange implements JsonSerializable
{
    public function __construct(
        public string $field,
        public ?string $before,
        public ?string $after,
    ) {}

    /**
     * @return array{field: string, before: string|null, after: string|null}
     */
    public function jsonSerialize(): array
    {
        return ['field' => $this->field, 'before' => $this->before, 'after' => $this->after];
    }
}
