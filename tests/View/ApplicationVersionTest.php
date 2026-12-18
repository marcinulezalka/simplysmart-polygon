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

namespace Simplysmart\Polygon\Tests\View;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Simplysmart\Polygon\View\ApplicationVersion;

/**
 * Odczyt najnowszej wydanej wersji z treści CHANGELOG.md (ApplicationVersion::latestRelease()) w formacie
 * Keep a Changelog — bez zależności od simplysmart/deploy, którego produkcja nigdy nie instaluje.
 */
final class ApplicationVersionTest extends TestCase
{
    #[Test]
    public function it_finds_the_first_versioned_release_heading(): void
    {
        $changelog = <<<'MD'
            # Changelog

            ## [Unreleased]

            ### Added

            - Coś nowego.

            ## [0.2.0] - 2026-11-06

            ### Added

            - Coś starszego.

            ## [0.1.0] - 2026-10-01
            MD;

        $this->assertSame('0.2.0', ApplicationVersion::latestRelease($changelog));
    }

    #[Test]
    public function it_ignores_the_unreleased_heading_when_there_is_no_release_yet(): void
    {
        $changelog = "# Changelog\n\n## [Unreleased]\n\n### Added\n\n- Coś nowego.\n";

        $this->assertNull(ApplicationVersion::latestRelease($changelog));
    }

    #[Test]
    public function it_returns_null_for_a_changelog_without_any_heading(): void
    {
        $this->assertNull(ApplicationVersion::latestRelease("Treść bez nagłówków.\n"));
    }
}
