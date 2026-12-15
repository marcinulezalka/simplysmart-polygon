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

namespace Simplysmart\Polygon\Scanner;

use Illuminate\Config\Repository;
use Illuminate\Contracts\Validation\ValidationRule;
use Simplysmart\Polygon\Support\PolygonConfig;

/**
 * Strony skanu wysyłane przez skaner dokumentów (pole `pages[]` — zdjęcia JPEG z kamery w kolejności stron, pole
 * `name` — nazwa pliku PDF bez rozszerzenia): reguły walidacji z limitami `polygon.scanner`, każda strona też
 * naprawdę czytelna jako obrazek (ReadablePage) — inaczej dompdf cicho wstawia do PDF własny obrazek zastępczy.
 */
final readonly class ScanPages
{
    public const string PAGES_FIELD = 'pages';

    public const string NAME_FIELD = 'name';

    /** Nazwa pliku, gdy żądanie jej nie podaje. */
    public const string DEFAULT_NAME = 'skan';

    private const int NAME_LENGTH = 120;

    public function __construct(
        private Repository $config,
    ) {}

    public function maxPages(): int
    {
        return max(1, $this->config->integer(PolygonConfig::SCANNER_MAX_PAGES));
    }

    public function maxPageKilobytes(): int
    {
        return max(1, $this->config->integer(PolygonConfig::SCANNER_MAX_PAGE_KILOBYTES));
    }

    /**
     * @return array<string, list<string|ValidationRule>>
     */
    public function rules(): array
    {
        return [
            self::PAGES_FIELD => ['required', 'array', 'min:1', 'max:' . $this->maxPages()],
            self::PAGES_FIELD . '.*' => ['required', 'file', 'mimes:jpg,jpeg', 'max:' . $this->maxPageKilobytes(), new ReadablePage()],
            self::NAME_FIELD => ['nullable', 'string', 'max:' . self::NAME_LENGTH],
        ];
    }
}
