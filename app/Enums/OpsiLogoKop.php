<?php

namespace App\Enums;

enum OpsiLogoKop: string
{
    case Kabupaten = 'kabupaten';
    case Garuda = 'garuda';

    public static function default(): self
    {
        return self::Kabupaten;
    }

    public function label(): string
    {
        return match ($this) {
            self::Kabupaten => 'Logo Kabupaten',
            self::Garuda => 'Logo Garuda',
        };
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $case): array => [
                'value' => $case->value,
                'label' => $case->label(),
            ],
            self::cases(),
        );
    }
}
