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

use Barryvdh\DomPDF\PDF;
use Illuminate\Http\UploadedFile;

/**
 * Wielostronicowy PDF A4 ze stron skanu (barryvdh/laravel-dompdf, widok `polygon::scanner.pdf`): każde zdjęcie na
 * osobnej stronie, dopasowane do pola strony z zachowaniem proporcji. Zdjęcia idą do dompdf jako `data:` URI, więc
 * dompdf nie czyta plików ani sieci. Wrapper PDF jest nowy przy każdym rozwiązaniu z kontenera (`dompdf.wrapper` to
 * bind), więc klasę rozwiązuje się na jedno użycie (wstrzyknięcie do metody kontrolera).
 */
final readonly class ScannedDocument
{
    public const string VIEW = 'polygon::scanner.pdf';

    private const string PAPER = 'a4';

    private const string JPEG = 'image/jpeg';

    public function __construct(
        private PDF $pdf,
    ) {}

    /**
     * @param list<UploadedFile> $pages Zdjęcia JPEG w kolejności stron.
     */
    public function render(array $pages): string
    {
        $images = array_map(static fn(UploadedFile $page): string => 'data:' . self::JPEG . ';base64,' . base64_encode((string) $page->getContent()), $pages);

        return $this->pdf->loadView(self::VIEW, ['images' => $images])->setPaper(self::PAPER)->output();
    }
}
