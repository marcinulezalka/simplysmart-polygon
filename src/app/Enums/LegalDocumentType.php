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

namespace Simplysmart\Polygon\Enums;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Dokument prawny aplikacji w wersjach (Models\LegalDocument): polityka cookies, polityka prywatności i klauzula
 * informacyjna RODO. Każdy ma etykietę odnośnika, wstęp i ikonę tytułu (lang/<język>/legal.php).
 */
enum LegalDocumentType: string implements HasLabel
{
    case Cookies = 'cookies';
    case Privacy = 'privacy';
    case Gdpr = 'gdpr';

    /**
     * Etykieta odnośnika (karta logowania, stopka, ekran zarządzania).
     */
    public function label(): string
    {
        return PackageText::get('legal.documents.' . $this->value . '.link');
    }

    /**
     * Krótki opis pod tytułem strony dokumentu.
     */
    public function lead(): string
    {
        return PackageText::get('legal.documents.' . $this->value . '.lead');
    }

    /**
     * Ikona tytułu strony dokumentu.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Cookies => 'cookie',
            self::Privacy => 'shield-check',
            self::Gdpr => 'lock',
        };
    }
}
