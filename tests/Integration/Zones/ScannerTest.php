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

namespace Simplysmart\Polygon\Tests\Integration\Zones;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;

/**
 * Skaner dokumentów (`<x-polygon::scanner>`, POST `account/scanner`): uruchamia się i składa PDF tylko na stacji
 * z zatwierdzoną kamerą — bez stacji albo z kamerą czekającą na zatwierdzenie komponent pokazuje wskazówkę, a trasa
 * odmawia; strony to zdjęcia JPEG w limicie `polygon.scanner`, wynik — PDF z jedną stroną na zdjęcie.
 */
class ScannerTest extends SignInTestCase
{
    private const string CAMERA_ID = 'f3a9c1d2e4b5a6978877665544332211';

    public function test_station_with_an_approved_camera_gets_a_pdf_with_a_page_per_photo(): void
    {
        $cookie = $this->stationWithCamera(approved: true);

        $response = $this->withCookie(self::DEVICE_COOKIE, $cookie)->scan([$this->photo(), $this->photo()])->assertOk();

        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('skierowanie.pdf', (string) $response->headers->get('Content-Disposition'));
        $pdf = (string) $response->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, preg_match_all('#/Type\s*/Page[^s]#', $pdf));
    }

    public function test_camera_awaiting_approval_does_not_scan(): void
    {
        $cookie = $this->stationWithCamera(approved: false);

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->scan([$this->photo()])->assertForbidden();
        $this->withCookie(self::DEVICE_COOKIE, $cookie)->get('/alpha/scanner')->assertOk()
            ->assertSee('Skanowanie kamerą działa na stacji roboczej z zatwierdzoną kamerą.')
            ->assertDontSee('data-pg-scanner', false);
    }

    public function test_browser_that_is_not_a_station_does_not_scan(): void
    {
        $this->signedIn($this->account(AlphaAccount::class), 'alpha')->scan([$this->photo()])->assertForbidden();
    }

    public function test_component_offers_the_approved_camera_of_the_station(): void
    {
        $cookie = $this->stationWithCamera(approved: true);

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->get('/alpha/scanner')->assertOk()
            ->assertSee('data-pg-scanner', false)
            ->assertSee('data-name="skierowanie"', false)
            ->assertSee('<option value="' . self::CAMERA_ID . '">Tracer FHD WEB007</option>', false)
            ->assertSee('Skanuj kamerą');
    }

    public function test_pages_must_be_jpeg_photos_within_the_limit(): void
    {
        $cookie = $this->stationWithCamera(approved: true);
        config([PolygonConfig::SCANNER_MAX_PAGES => 1]);

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->scan([$this->photo(), $this->photo()]);
        $this->assertNotSame('', $this->sessionError('pages'));

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->scan([UploadedFile::fake()->create('strona.pdf', 10, 'application/pdf')]);
        $this->assertNotSame('', $this->sessionError('pages.0'));
    }

    public function test_a_page_that_is_not_a_readable_image_is_rejected(): void
    {
        $cookie = $this->stationWithCamera(approved: true);

        $this->withCookie(self::DEVICE_COOKIE, $cookie)->scan([UploadedFile::fake()->create('strona.jpg', 10, 'image/jpeg')]);
        $this->assertNotSame('', $this->sessionError('pages.0'));
    }

    /**
     * Konto z zapamiętaną przeglądarką (stacją) i zgłoszoną na niej kamerą, zatwierdzoną albo nie; zwraca ciasteczko stacji.
     */
    private function stationWithCamera(bool $approved): string
    {
        $account = $this->account(AlphaAccount::class, pin: self::PIN);
        $cookie = $this->signInRemembering();
        $this->withCookie(self::DEVICE_COOKIE, $cookie)->post('/alpha/account/devices/peripherals', ['kind' => 'camera', 'name' => 'Tracer FHD WEB007', 'hardware_id' => self::CAMERA_ID]);

        if ($approved) {
            DB::table('alpha_trusted_peripherals')->update(['approved_at' => now(), 'approved_by' => $account->id]);
        }

        return $cookie;
    }

    /**
     * @param list<UploadedFile> $pages
     *
     * @return TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function scan(array $pages): TestResponse
    {
        return $this->post('/alpha/account/scanner', ['name' => 'skierowanie', 'pages' => $pages]);
    }

    private function photo(): UploadedFile
    {
        return UploadedFile::fake()->image('strona.jpg', 64, 90);
    }
}
