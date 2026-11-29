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

namespace Simplysmart\Polygon\Prelaunch;

use Illuminate\Config\Repository;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Dokument prawny strony startowej Polygon (views/prelaunch/legal.blade.php): polityka prywatności i polityka cookies.
 * Treść w lang `prelaunch.legal.<dokument>.*`, administrator danych z konfiguracji (`POLYGON_PRELAUNCH_CONTROLLER`,
 * `POLYGON_PRELAUNCH_PRIVACY_EMAIL`). Zmiana treści dokumentu wymaga przesunięcia `UPDATED_AT`.
 */
enum LegalDocument: string
{
    case Privacy = 'privacy';
    case Cookies = 'cookies';

    /** Data ostatniej zmiany treści obu dokumentów (pokazywana pod tytułem). */
    public const string UPDATED_AT = '2026-11-29';

    public function routeName(): string
    {
        return match ($this) {
            self::Privacy => 'polygon.privacy',
            self::Cookies => 'polygon.cookies',
        };
    }

    public function title(): string
    {
        return text('prelaunch.legal.' . $this->value . '.title');
    }

    /** Nazwa ikony w resources/icons/lucide.json. */
    public function icon(): string
    {
        return match ($this) {
            self::Privacy => 'shield',
            self::Cookies => 'cookie',
        };
    }

    /**
     * Sekcje dokumentu w kolejności: klucz sekcji (lang `prelaunch.legal.<dokument>.<sekcja>.heading`, akapity `p1`…,
     * punkty listy `items.1`…) → liczba akapitów i punktów. Widok dokłada pod niektórymi sekcjami polityki cookies dane
     * z kodu (kategorie zgód, tabela ciasteczek, przycisk ustawień, instrukcje przeglądarek).
     *
     * @return array<string, array{paragraphs: int, items: int}>
     */
    public function sections(): array
    {
        return match ($this) {
            self::Privacy => [
                'controller' => ['paragraphs' => 2, 'items' => 0],
                'data' => ['paragraphs' => 1, 'items' => 3],
                'purposes' => ['paragraphs' => 1, 'items' => 3],
                'retention' => ['paragraphs' => 2, 'items' => 0],
                'recipients' => ['paragraphs' => 2, 'items' => 0],
                'rights' => ['paragraphs' => 2, 'items' => 6],
                'voluntary' => ['paragraphs' => 2, 'items' => 0],
                'cookies' => ['paragraphs' => 1, 'items' => 0],
                'changes' => ['paragraphs' => 1, 'items' => 0],
            ],
            self::Cookies => [
                'what' => ['paragraphs' => 2, 'items' => 0],
                'categories' => ['paragraphs' => 1, 'items' => 0],
                'list' => ['paragraphs' => 1, 'items' => 0],
                'manage' => ['paragraphs' => 2, 'items' => 0],
                'browser' => ['paragraphs' => 2, 'items' => 0],
                'changes' => ['paragraphs' => 1, 'items' => 0],
            ],
        };
    }

    /**
     * Zamienniki w treści dokumentu: administrator danych i skrzynka do spraw danych osobowych.
     *
     * @return array{controller: string, email: string}
     */
    public static function replacements(Repository $config): array
    {
        return [
            'controller' => $config->string(PolygonConfig::PRELAUNCH_CONTROLLER),
            'email' => $config->string(PolygonConfig::PRELAUNCH_PRIVACY_EMAIL),
        ];
    }
}
