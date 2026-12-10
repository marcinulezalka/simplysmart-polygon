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

namespace Simplysmart\Polygon\Tests\Mail;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\Mail\Imap\HtmlText;

/**
 * Treść HTML wiadomości jako czysty tekst (Mail\Imap\HtmlText): bez skryptów, stylów i znaczników.
 */
final class HtmlTextTest extends TestCase
{
    #[Test]
    public function html_becomes_plain_text_without_scripts_or_tags(): void
    {
        $html = '<html><head><title>T</title><style>p{color:red}</style></head><body><p>Dzień&nbsp;dobry,</p>'
            . '<script>alert(document.cookie)</script><img src=x onerror="alert(1)"><p>formularz <b>nie działa</b>.<br>Jan</p></body></html>';

        $this->assertSame("Dzień dobry,\nformularz nie działa.\nJan", HtmlText::from($html));
    }
}
