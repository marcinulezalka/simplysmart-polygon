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

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Simplysmart\Polygon\Contracts\InterfaceLocales;
use Simplysmart\Polygon\Contracts\ZoneRegistry;
use Simplysmart\Polygon\Database\Seeders\HeroOrganizationSeeder;
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Profile\AccountAvatar;
use Simplysmart\Polygon\Profile\AccountLocale;
use Simplysmart\Polygon\Support\Initials;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;
use Simplysmart\Polygon\Zones\ZoneDefinition;
use Simplysmart\Polygon\Zones\ZoneView;

/**
 * Profil konta w panelu (`polygon.account.profile`): imię i nazwisko, język interfejsu stosowany na kolejnych ekranach
 * (`json_default_settings.locale`), awatar — inicjały, kolor i zdjęcie zaszyfrowane na dysku, podgląd tylko dla
 * właściciela — i awatar w górnym pasku; ekran profilu jest dla strefy opcjonalny.
 */
class PanelProfileTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl', 'en'], PolygonConfig::ENCRYPTED_DISK => 'avatars']);
        Storage::fake('avatars');
        $this->app->make(InterfaceLocales::class)->forget();
        $this->seed(HeroOrganizationSeeder::class);
        $this->app->make(Installer::class)->install();
    }

    public function test_the_account_edits_its_name(): void
    {
        $account = $this->signedInAccount('Anna Nowak');

        $this->get(route('polygon.account.profile'))
            ->assertOk()
            ->assertSee('value="Anna Nowak"', false)
            ->assertSee('value="anna@example.com" readonly', false)
            ->assertSee('href="' . route('polygon.account.profile') . '"', false)
            ->assertSee('class="pg-panel__account"', false);

        $this->put(route('polygon.account.profile.update'), ['name' => '  Anna Kowalska ', 'locale' => ''])
            ->assertRedirect(route('polygon.account.profile'))
            ->assertSessionHas('status', 'Profil zapisany.');

        $account->refresh();
        $this->assertSame('Anna Kowalska', $account->displayName());
        $this->assertNull($account->defaultSetting(AccountLocale::SETTING));

        $this->put(route('polygon.account.profile.update'), ['name' => '', 'locale' => 'de'])
            ->assertSessionHasErrors(['name', 'locale']);
    }

    public function test_the_chosen_language_applies_to_the_next_screens(): void
    {

        $account = $this->signedInAccount();
        $this->put(route('polygon.account.profile.update'), ['name' => 'Anna Nowak', 'locale' => 'en'])
            ->assertSessionHas('status', 'Profile saved.');
        $this->assertSame('en', $account->refresh()->defaultSetting(AccountLocale::SETTING));
        $this->assertNull($account->jsonAttribute(AccountLocale::SETTING));

        $this->get(route('polygon.account.profile'))->assertOk()->assertSee('<html lang="en"', false)->assertSeeText('Interface language');

        $this->put(route('polygon.account.profile.update'), ['name' => 'Anna Nowak', 'locale' => '']);
        $this->app->setLocale('pl');
        $this->get(route('polygon.account.profile'))->assertSee('<html lang="pl"', false);
    }

    public function test_one_language_hides_the_choice(): void
    {
        config(['polygon.locale.enabled' => ['pl']]);
        $this->app->make(InterfaceLocales::class)->forget();
        $this->signedInAccount();

        $this->get(route('polygon.account.profile'))->assertOk()->assertDontSee('name="locale"', false);
        $this->put(route('polygon.account.profile.update'), ['name' => 'Anna', 'locale' => 'en'])->assertSessionHasErrors('locale');
    }

    public function test_the_avatar_is_saved_with_an_encrypted_photo_replaced_and_removed(): void
    {
        $account = $this->signedInAccount();
        $png = UploadedFile::fake()->image('me.png', 64, 64);

        $this->put(route('polygon.account.avatar.update'), $this->avatarForm(['avatar_initials' => 'an', 'avatar_color' => '#1d4ed8', 'avatar' => $png]))
            ->assertRedirect(route('polygon.account.profile'))
            ->assertSessionHas('status', 'Zapisano awatar.');
        $first = $this->photoPath($account);
        Storage::disk('avatars')->assertExists($first);
        $this->assertStringStartsWith('avatars/', $first);
        $this->assertNotSame((string) file_get_contents($png->getRealPath()), Storage::disk('avatars')->get($first));
        $this->assertSame(['initials' => 'AN', 'color' => '#1D4ED8', 'photo' => $first, 'photo_mime' => 'image/png'], $account->defaultSetting(AccountAvatar::SETTING));
        $this->assertNull($account->jsonAttribute(AccountAvatar::SETTING));

        $photo = $this->app->make(AccountAvatar::class)->data($this->app->make(ZoneRegistry::class)->get('polygon'), $account)->photo;
        $this->assertNotNull($photo);
        $this->get(route('polygon.dashboard'))->assertSee(e($photo), false);
        $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame((string) file_get_contents($png->getRealPath()), $this->get($photo)->getContent());

        $this->put(route('polygon.account.avatar.update'), $this->avatarForm(['avatar' => UploadedFile::fake()->image('new.jpg', 80, 80)]));
        $second = $this->photoPath($account);
        Storage::disk('avatars')->assertMissing($first);
        $this->get(route('polygon.account.avatar'))->assertHeader('Content-Type', 'image/jpeg');

        $this->put(route('polygon.account.avatar.update'), $this->avatarForm(['avatar_remove' => '1']))->assertSessionHas('status', 'Zapisano awatar.');
        Storage::disk('avatars')->assertMissing($second);
        $this->assertNull($account->refresh()->defaultSetting('avatar.photo'));
        $this->get(route('polygon.account.avatar'))->assertNotFound();
    }

    public function test_the_avatar_form_is_validated(): void
    {
        $this->signedInAccount();

        $this->put(route('polygon.account.avatar.update'), $this->avatarForm(['avatar_initials' => 'ABC', 'avatar_color' => 'teal']))->assertSessionHasErrors(['avatar_initials', 'avatar_color']);
        $this->put(route('polygon.account.avatar.update'), $this->avatarForm(['avatar' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')]))->assertSessionHasErrors('avatar');
        $this->put(route('polygon.account.avatar.update'), $this->avatarForm(['avatar' => UploadedFile::fake()->image('big.png')->size(AccountAvatar::MAX_PHOTO_KILOBYTES + 1)]))->assertSessionHasErrors('avatar');
        $this->assertSame([], Storage::disk('avatars')->allFiles());
    }

    public function test_the_security_page_leads_back_to_the_app(): void
    {
        $this->signedInAccount('Anna Nowak');

        $this->get(route('polygon.account.security'))->assertOk()
            ->assertSee('href="' . route('polygon.dashboard') . '"', false)
            ->assertSee('Wróć do aplikacji');
    }

    public function test_guests_do_not_see_the_profile(): void
    {
        $this->get(route('polygon.account.profile'))->assertRedirect(route('polygon.auth.login'));
        $this->get(route('polygon.account.avatar'))->assertRedirect(route('polygon.auth.login'));
    }

    public function test_initials_come_from_the_name_or_the_email(): void
    {
        $this->assertSame('AN', Initials::of('anna  maria nowak', 'x@example.com'));
        $this->assertSame('Ł', Initials::of('łucja', 'x@example.com'));
        $this->assertSame('X', Initials::of(' ', 'x@example.com'));
        $this->assertSame('', Initials::of(''));

        $account = $this->polygonAccount('Anna Maria Nowak', 'anna@example.com');
        $avatar = $this->app->make(AccountAvatar::class);
        $this->assertSame('AN', $avatar->initials($account));
        $this->assertSame(AccountAvatar::DEFAULT_COLOR, $avatar->color($account));
    }

    public function test_the_profile_screen_is_optional(): void
    {
        $alpha = $this->app->make(ZoneRegistry::class)->get('alpha');
        $views = $alpha->views;
        unset($views[ZoneView::Profile->value]);
        $withoutProfile = new ZoneDefinition($alpha->name, $alpha->routeNamePrefix, $alpha->slug, $alpha->guard, $alpha->provider, $alpha->model, $alpha->routesPath, $alpha->session, $alpha->authSettings, $alpha->textNamespace, $views);

        $this->assertTrue($alpha->hasView(ZoneView::Profile));
        $this->assertFalse($withoutProfile->hasView(ZoneView::Profile));
        $this->assertTrue($withoutProfile->hasScreens());
    }

    private function photoPath(ZoneAccount $account): string
    {
        $path = $account->refresh()->defaultSetting('avatar.photo');
        $this->assertIsString($path);

        return $path;
    }

    /**
     * @param array<string, mixed> $fields
     *
     * @return array<string, mixed>
     */
    private function avatarForm(array $fields): array
    {
        return [...['avatar_initials' => 'AN', 'avatar_color' => '#0F766E'], ...$fields];
    }

    private function signedInAccount(string $name = 'Anna Nowak'): ZoneAccount
    {
        $account = $this->polygonAccount($name, 'anna@example.com');
        $this->signedIn($account, 'polygon');

        return $account;
    }
}
