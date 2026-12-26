<?php

namespace App\Enums;

enum StarCategory: string
{
    case Film = 'film';
    case Music = 'music';
    case Sport = 'sport';
    case Stage = 'stage';
    case Television = 'television';
    case Other = 'other';

    public function label(): string
    {
        return $this->name;
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $category): array => ['value' => $category->value, 'label' => $category->label()],
            self::cases(),
        );
    }
}
