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

namespace Simplysmart\Polygon\Tests\Integration\Panel;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\Dictionaries\Language;
use Simplysmart\Polygon\Models\PolygonAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;

/**
 * Zakładka „Tłumaczenia” słowników panelu: postęp i pobranie szablonów włączonych języków, eksport wszystkich, pusty
 * szablon, przesłanie plików do lang/vendor (tylko włączony język inny niż źródłowy) i uprawnienia.
 */
class PanelTranslationsTest extends ZoneTestCase
{
    use PanelAccounts;

    private Filesystem $files;

    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl']]);
        $this->files = new Filesystem();
        $this->root = sys_get_temp_dir() . '/panel-translations-' . uniqid();
        $this->files->ensureDirectoryExists($this->root . '/lang');
        $this->app->useLangPath($this->root . '/lang');
        $this->app->forgetInstance('translation.loader');
        $this->app->forgetInstance('translator');
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();

        foreach (['pl' => 'polski', 'en' => 'angielski', 'de' => 'niemiecki'] as $code => $name) {
            (new Language())->forceFill(['name' => $name, 'code' => $code, 'is_active' => $code !== 'de', 'is_default' => $code === 'pl'])->save();
        }
    }

    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->root);

        parent::tearDown();
    }

    public function test_enabled_languages_are_listed_and_downloaded(): void
    {
        $this->signedIn($this->support(), 'polygon');

        $this->get(route('polygon.dictionaries.translations'))->assertOk()
            ->assertSee('angielski')->assertDontSee('niemiecki')->assertSee('Pusty szablon nowego języka')->assertSee('Prześlij tłumaczenia');

        $download = $this->get(route('polygon.dictionaries.translations.download', ['language' => 'en']))->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename=translations-en.json');
        $download->assertJsonFragment(['polygon::actions.save' => ['source' => 'Zapisz', 'translation' => 'Save']]);
        $this->get(route('polygon.dictionaries.translations.download', ['language' => 'de']))->assertNotFound();
        $this->get(route('polygon.dictionaries.translations.download', ['language' => 'pl']))->assertNotFound();

        $this->assertSame('', $this->get(route('polygon.dictionaries.translations.template'))->assertOk()->json('language'));
        $this->get(route('polygon.dictionaries.translations.export'))->assertOk()->assertJsonCount(1, 'languages')->assertJsonPath('languages.0.language', 'en');
    }

    public function test_uploaded_files_are_imported_for_enabled_languages_only(): void
    {
        $this->signedIn($this->support(), 'polygon');
        $this->assertSame('en', $this->get(route('polygon.dictionaries.translations.export'))->json('languages.0.language'));
        $export = ['source' => 'pl', 'languages' => [['language' => 'en', 'source' => 'pl', 'texts' => [
            'polygon::actions.save' => ['source' => 'Zapisz', 'translation' => 'Store'],
            'polygon::actions.cancel' => ['source' => 'Anuluj', 'translation' => ''],
        ]]]];

        $this->post(route('polygon.dictionaries.translations.import'), ['files' => [$this->upload('all.json', $export)]])
            ->assertRedirect()->assertSessionHas('status', 'Zapisano tłumaczeń: 1.');
        $this->assertSame(['save' => 'Store'], require $this->root . '/lang/vendor/polygon/en/actions.php');

        $german = ['language' => 'de', 'source' => 'pl', 'texts' => ['polygon::actions.save' => ['source' => 'Zapisz', 'translation' => 'Speichern']]];
        $this->post(route('polygon.dictionaries.translations.import'), ['files' => [$this->upload('de.json', $german)]])->assertSessionHasErrors('files');
        $this->post(route('polygon.dictionaries.translations.import'), ['files' => [UploadedFile::fake()->createWithContent('bad.json', '{"texts": []}')]])->assertSessionHasErrors('files');
        $this->post(route('polygon.dictionaries.translations.import'), ['files' => [UploadedFile::fake()->createWithContent('en.txt', '{}')]])->assertSessionHasErrors('files.0');
        $this->assertFileDoesNotExist($this->root . '/lang/vendor/polygon/de/actions.php');
    }

    public function test_viewers_download_but_cannot_upload(): void
    {
        $this->signedIn($this->polygonAccount('Viewer', 'viewer@example.com', ['support']), 'polygon');
        $this->get(route('polygon.dictionaries.translations'))->assertOk()->assertDontSee('Prześlij tłumaczenia');
        $this->get(route('polygon.dictionaries.translations.export'))->assertOk();
        $this->post(route('polygon.dictionaries.translations.import'), ['files' => [$this->upload('en.json', [])]])->assertForbidden();

        $this->signedIn($this->account(PolygonAccount::class, ['email' => 'guest@example.com']), 'polygon');
        $this->get(route('polygon.dictionaries.translations.export'))->assertForbidden();
    }

    /**
     * @param array<mixed> $data
     */
    private function upload(string $name, array $data): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, json_encode($data, JSON_THROW_ON_ERROR));
    }
}
