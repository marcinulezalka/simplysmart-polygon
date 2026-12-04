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

namespace Simplysmart\Polygon\Mail;

use Simplysmart\Polygon\Files\ImageFile;

/**
 * Logo w layoucie maila: nazwa (tekst alternatywny) i obraz do osadzenia (`$message->embedData()`).
 */
final readonly class MailLogo
{
    public function __construct(
        public string $name,
        public ImageFile $file,
    ) {}

    /**
     * Źródło obrazu: osadzony załącznik w wysyłanym mailu, a w podglądzie (bez `$message`) — data URI.
     */
    public function source(mixed $message): string
    {
        if (is_object($message) && method_exists($message, 'embedData')) {
            $cid = $message->embedData($this->file->contents, 'logo.' . $this->file->extension(), $this->file->mimeType);

            return is_string($cid) ? $cid : '';
        }

        return 'data:' . $this->file->mimeType . ';base64,' . base64_encode($this->file->contents);
    }
}
