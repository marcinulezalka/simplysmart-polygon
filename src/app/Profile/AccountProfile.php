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

use Simplysmart\Polygon\Database\ColumnNames;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Zones\ZoneDefinition;

/**
 * Profil konta strefy: zapis imienia i nazwiska, koloru awatara i języka (null — domyślny) oraz dane awatara do widoku
 * (inicjały z nazwy albo adresu e-mail, zdjęcie, kolor wybrany albo wyliczony z adresu).
 */
final readonly class AccountProfile
{
    public function __construct(
        private AccountAvatar $avatars,
    ) {}

    public function update(ZoneAccount $account, string $name, AvatarColor $color, ?string $locale): void
    {
        $account->forceFill([ColumnNames::NAME => $name]);
        $account->putJsonAttributes([AvatarColor::ATTRIBUTE => $color->value, AccountLocale::ATTRIBUTE => $locale]);
    }

    public function color(ZoneAccount $account): AvatarColor
    {
        $value = $account->jsonAttribute(AvatarColor::ATTRIBUTE);

        return (is_string($value) ? AvatarColor::tryFrom($value) : null) ?? AvatarColor::forSeed($account->emailAddress());
    }

    public function avatar(ZoneDefinition $zone, ZoneAccount $account): AvatarData
    {
        return new AvatarData(self::initials($account->displayName(), $account->emailAddress()), $this->avatars->url($zone, $account), $this->color($account)->hex());
    }

    /**
     * Pierwsze litery pierwszego i ostatniego słowa nazwy (`Anna Maria Nowak` → `AN`), a bez nazwy — pierwsza litera
     * adresu e-mail.
     */
    public static function initials(string $name, string $email): string
    {
        $words = preg_split('/\s+/u', trim($name), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $letters = array_map(static fn(string $word): string => mb_substr($word, 0, 1), count($words) > 1 ? [$words[0], $words[count($words) - 1]] : $words);

        return mb_strtoupper($letters === [] ? mb_substr($email, 0, 1) : implode('', $letters));
    }
}
