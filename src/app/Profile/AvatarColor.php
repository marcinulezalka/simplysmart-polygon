<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

namespace Simplysmart\Polygon\Profile;

/**
 * Kolor awatara konta (`json_attributes.avatar_color`): tło koła z inicjałami w <x-polygon::avatar> (kolor przyciemniony
 * do 24% na powierzchni, więc inicjały w `on-surface` są czytelne w każdym trybie). Bez wyboru — kolor wyliczony
 * z adresu e-mail (forSeed()).
 */
enum AvatarColor: string
{
    public const string ATTRIBUTE = 'avatar_color';

    case Slate = 'slate';
    case Red = 'red';
    case Amber = 'amber';
    case Green = 'green';
    case Teal = 'teal';
    case Blue = 'blue';
    case Violet = 'violet';
    case Pink = 'pink';

    /**
     * Kolor wyliczony z wartości (np. adresu e-mail): ten sam dla tej samej wartości, różne wartości rozkładają się po palecie.
     */
    public static function forSeed(string $seed): self
    {
        $cases = self::cases();

        return $cases[crc32(mb_strtolower(trim($seed))) % count($cases)];
    }

    /**
     * Kolor `#RRGGBB` dla <x-polygon::avatar>.
     */
    public function hex(): string
    {
        return match ($this) {
            self::Slate => '#64748b',
            self::Red => '#dc2626',
            self::Amber => '#d97706',
            self::Green => '#16a34a',
            self::Teal => '#0d9488',
            self::Blue => '#2563eb',
            self::Violet => '#7c3aed',
            self::Pink => '#db2777',
        };
    }

    public function label(): string
    {
        return text('account.profile.colors.' . $this->value);
    }
}
