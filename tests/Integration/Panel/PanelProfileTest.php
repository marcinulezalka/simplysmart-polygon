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
use Simplysmart\Polygon\Install\Installer;
use Simplysmart\Polygon\Models\ZoneAccount;
use Simplysmart\Polygon\Profile\AccountAvatar;
use Simplysmart\Polygon\Profile\AccountProfile;
use Simplysmart\Polygon\Profile\AvatarColor;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Tests\Integration\Zones\ZoneTestCase;
use Simplysmart\Polygon\Zones\ZoneDefinition;
use Simplysmart\Polygon\Zones\ZoneView;

/**
 * Profil konta w panelu (`polygon.account.profile`): imię i nazwisko, kolor awatara, język interfejsu stosowany na kolejnych
 * ekranach, zdjęcie awatara tylko dla właściciela i awatar w górnym pasku; ekran profilu jest dla strefy opcjonalny.
 */
class PanelProfileTest extends ZoneTestCase
{
    use PanelAccounts;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.locale' => 'pl', 'polygon.locale.enabled' => ['pl', 'en'], PolygonConfig::AVATAR_DISK => 'avatars']);
        Storage::fake('avatars');
        $this->app->make(InterfaceLocales::class)->forget();
        $this->app->make(Installer::class)->install();
    }

    public function test_the_account_edits_its_name_and_avatar_colour(): void
    {
        $account = $this->signedInAccount('Anna Nowak');

        $this->get(route('polygon.account.profile'))
            ->assertOk()
            ->assertSee('value="Anna Nowak"', false)
            ->assertSee('value="anna@example.com" readonly', false)
            ->assertSee('href="' . route('polygon.account.profile') . '"', false)
            ->assertSee('class="pg-panel__account"', false);

        $this->put(route('polygon.account.profile.update'), ['name' => '  Anna Kowalska ', 'avatar_color' => 'teal', 'locale' => ''])
            ->assertRedirect(route('polygon.account.profile'))
            ->assertSessionHas('status', 'Profil zapisany.');

        $account->refresh();
        $this->assertSame('Anna Kowalska', $account->displayName());
        $this->assertSame(AvatarColor::Teal, $this->app->make(AccountProfile::class)->color($account));
        $this->assertNull($account->jsonAttribute('locale'));

        $this->put(route('polygon.account.profile.update'), ['name' => '', 'avatar_color' => 'gold', 'locale' => 'de'])
            ->assertSessionHasErrors(['name', 'avatar_color', 'locale']);
    }

    public function test_the_chosen_language_applies_to_the_next_screens(): void
    {
        $this->signedInAccount();

        $this->put(route('polygon.account.profile.update'), ['name' => 'Anna Nowak', 'avatar_color' => 'blue', 'locale' => 'en'])
            ->assertSessionHas('status', 'Profile saved.');

        $this->get(route('polygon.account.profile'))->assertOk()->assertSee('<html lang="en"', false)->assertSeeText('Interface language');

        $this->put(route('polygon.account.profile.update'), ['name' => 'Anna Nowak', 'avatar_color' => 'blue', 'locale' => '']);
        $this->app->setLocale('pl');
        $this->get(route('polygon.account.profile'))->assertSee('<html lang="pl"', false);
    }

    public function test_one_language_hides_the_choice(): void
    {
        config(['polygon.locale.enabled' => ['pl']]);
        $this->app->make(InterfaceLocales::class)->forget();
        $this->signedInAccount();

        $this->get(route('polygon.account.profile'))->assertOk()->assertDontSee('name="locale"', false);
        $this->put(route('polygon.account.profile.update'), ['name' => 'Anna', 'avatar_color' => 'blue', 'locale' => 'en'])->assertSessionHasErrors('locale');
    }

    public function test_the_photo_is_stored_privately_replaced_and_removed(): void
    {
        $account = $this->signedInAccount();

        $this->post(route('polygon.account.avatar.store'), ['avatar' => UploadedFile::fake()->image('me.png', 64, 64)])
            ->assertRedirect(route('polygon.account.profile'))
            ->assertSessionHas('status', 'Zdjęcie zapisane.');
        $first = $this->photoPath($account);
        Storage::disk('avatars')->assertExists($first);
        $this->assertStringStartsWith('accounts/polygon/' . $account->token . '/', $first);

        $photo = $this->app->make(AccountProfile::class)->avatar($this->app->make(ZoneRegistry::class)->get('polygon'), $account)->photo;
        $this->assertNotNull($photo);
        $this->get(route('polygon.dashboard'))->assertSee(e($photo), false);
        $this->get($photo)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->post(route('polygon.account.avatar.store'), ['avatar' => UploadedFile::fake()->image('new.jpg', 80, 80)]);
        $second = $this->photoPath($account);
        Storage::disk('avatars')->assertMissing($first);
        $this->get(route('polygon.account.avatar'))->assertHeader('Content-Type', 'image/jpeg');

        $this->delete(route('polygon.account.avatar.destroy'))->assertSessionHas('status', 'Zdjęcie usunięte.');
        Storage::disk('avatars')->assertMissing($second);
        $this->assertNull($account->refresh()->jsonAttribute(AccountAvatar::ATTRIBUTE));
        $this->get(route('polygon.account.avatar'))->assertNotFound();
    }

    public function test_only_images_are_accepted(): void
    {
        $this->signedInAccount();

        $this->post(route('polygon.account.avatar.store'), ['avatar' => UploadedFile::fake()->create('cv.pdf', 10, 'application/pdf')])->assertSessionHasErrors('avatar');
        $this->post(route('polygon.account.avatar.store'), ['avatar' => UploadedFile::fake()->image('big.png')->size(AccountAvatar::MAX_KILOBYTES + 1)])->assertSessionHasErrors('avatar');
        $this->assertSame([], Storage::disk('avatars')->allFiles());
    }

    public function test_guests_do_not_see_the_profile(): void
    {
        $this->get(route('polygon.account.profile'))->assertRedirect(route('polygon.auth.login'));
        $this->get(route('polygon.account.avatar'))->assertRedirect(route('polygon.auth.login'));
    }

    public function test_initials_come_from_the_name_or_the_email(): void
    {
        $this->assertSame('AN', AccountProfile::initials('anna  maria nowak', 'x@example.com'));
        $this->assertSame('Ł', AccountProfile::initials('łucja', 'x@example.com'));
        $this->assertSame('X', AccountProfile::initials(' ', 'x@example.com'));
        $this->assertSame(AvatarColor::forSeed('Anna@Example.com '), AvatarColor::forSeed('anna@example.com'));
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
        $entry = $account->refresh()->jsonAttribute(AccountAvatar::ATTRIBUTE);
        $path = is_array($entry) ? ($entry['path'] ?? null) : null;
        $this->assertIsString($path);

        return $path;
    }

    private function signedInAccount(string $name = 'Anna Nowak'): ZoneAccount
    {
        $account = $this->polygonAccount($name, 'anna@example.com');
        $this->signedIn($account, 'polygon');

        return $account;
    }
}
