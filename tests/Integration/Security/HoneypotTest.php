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

namespace Simplysmart\Polygon\Tests\Integration\Security;

use Illuminate\Contracts\Encryption\StringEncrypter;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Simplysmart\Polygon\Http\HoneypotRoutes;
use Simplysmart\Polygon\Http\Middleware\BlockBannedIps;
use Simplysmart\Polygon\Mail\LoginCodeMail;
use Simplysmart\Polygon\Security\Honeypot\FormHoneypot;
use Simplysmart\Polygon\Security\Honeypot\IpBans;
use Simplysmart\Polygon\Support\PolygonConfig;
use Simplysmart\Polygon\Tests\Fixtures\Zones\AlphaAccount;
use Simplysmart\Polygon\Tests\Integration\Zones\SignInTestCase;

/**
 * Pułapki na boty (`polygon.honeypot`, Security\Honeypot): fałszywe logowanie pod adresami pułapek, ban IP (od razu po POST,
 * po progu wejść GET), biała lista, komenda zdejmująca ban i pułapka w formularzu logowania strefy.
 */
class HoneypotTest extends SignInTestCase
{
    private const string BOT = '198.51.100.23';

    private const string TRAP = '/wp-login.php';

    protected function setUp(): void
    {
        parent::setUp();

        config([PolygonConfig::HONEYPOT_ROUTES => true, PolygonConfig::HONEYPOT_FORMS => true]);
        $this->app->make(HoneypotRoutes::class)->register();
        Route::getRoutes()->refreshNameLookups();

        $this->app->make(HttpKernel::class)->prependMiddleware(BlockBannedIps::class);
    }

    public function test_a_trap_address_shows_a_fake_sign_in_page_without_a_session(): void
    {
        $response = $this->fromBot()->get(self::TRAP);

        $response->assertOk()->assertSee('name="email"', false)->assertDontSee('name="_token"', false);
        $this->assertSame([], $response->headers->getCookies());
        $this->assertFalse($this->bans()->isBanned(self::BOT));
    }

    public function test_a_wildcard_trap_catches_nested_addresses(): void
    {
        $this->fromBot()->get('/wp-admin/install.php')->assertOk();
    }

    public function test_posting_to_a_trap_always_fails_and_bans_the_address(): void
    {
        $this->fromBot()->post(self::TRAP, ['email' => 'root@example.com', 'password' => 'secret'])
            ->assertOk()
            ->assertSeeText(text('sign_in.failure'))
            ->assertSee('value="root@example.com"', false);

        $this->assertTrue($this->bans()->isBanned(self::BOT));
        $this->fromBot()->get(route('alpha.auth.login'))->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.24'])->get(route('alpha.auth.login'))->assertOk();
    }

    public function test_visits_ban_only_after_the_threshold(): void
    {
        config([PolygonConfig::HONEYPOT_GET_HITS_THRESHOLD => 3]);

        $this->fromBot()->get(self::TRAP);
        $this->fromBot()->get('/phpmyadmin');
        $this->assertFalse($this->bans()->isBanned(self::BOT));

        $this->fromBot()->get('/.env');
        $this->assertTrue($this->bans()->isBanned(self::BOT));
    }

    public function test_the_ban_expires(): void
    {
        $this->fromBot()->post(self::TRAP);

        $this->travel(config()->integer(PolygonConfig::HONEYPOT_BAN_MINUTES) + 1)->minutes();

        $this->assertFalse($this->bans()->isBanned(self::BOT));
    }

    public function test_whitelisted_addresses_are_never_banned(): void
    {
        config([PolygonConfig::HONEYPOT_WHITELIST => ['198.51.100.0/24']]);

        $this->fromBot()->post(self::TRAP);

        $this->assertFalse($this->bans()->isBanned(self::BOT));
    }

    public function test_bans_are_stored_by_hash_only(): void
    {
        $this->fromBot()->post(self::TRAP);

        $this->assertStringNotContainsString(self::BOT, IpBans::key('ban', self::BOT));
        $this->assertTrue(cache()->has(IpBans::key('ban', self::BOT)));
    }

    public function test_real_routes_win_over_traps(): void
    {
        config([PolygonConfig::HONEYPOT_PATHS => ['polygon/{any}']]);
        $this->app->make(HoneypotRoutes::class)->register();

        $this->fromBot()->get(route('polygon.auth.login'))->assertOk()->assertSee('name="_token"', false);
        $this->assertFalse($this->bans()->isBanned(self::BOT));
    }

    public function test_the_unban_command_lifts_the_ban(): void
    {
        $this->fromBot()->post(self::TRAP);

        $this->assertSame(0, Artisan::call('polygon:honeypot:unban', ['ip' => self::BOT]));
        $this->assertFalse($this->bans()->isBanned(self::BOT));

        $this->assertSame(0, Artisan::call('polygon:honeypot:unban', ['ip' => self::BOT]));
        $this->assertSame(1, Artisan::call('polygon:honeypot:unban', ['ip' => 'not-an-ip']));
    }

    public function test_the_sign_in_form_carries_the_hidden_trap(): void
    {
        $this->get(route('polygon.auth.login'))
            ->assertOk()
            ->assertSee('name="' . FormHoneypot::TRAP_FIELD . '"', false)
            ->assertSee('name="' . FormHoneypot::TIMESTAMP_FIELD . '"', false);
    }

    public function test_a_human_sign_in_still_gets_the_code(): void
    {
        $this->account(AlphaAccount::class);

        $this->signIn(['email' => self::EMAIL, FormHoneypot::TIMESTAMP_FIELD => $this->renderedAgo(5)])->assertRedirect(route('alpha.auth.code'));

        Mail::assertSent(LoginCodeMail::class);
        $this->assertFalse($this->bans()->isBanned(self::BOT));
    }

    public function test_a_filled_trap_field_looks_the_same_but_sends_nothing_and_bans(): void
    {
        $this->account(AlphaAccount::class);

        $this->signIn(['email' => self::EMAIL, FormHoneypot::TRAP_FIELD => 'https://spam.example', FormHoneypot::TIMESTAMP_FIELD => $this->renderedAgo(5)])
            ->assertRedirect(route('alpha.auth.code'));

        Mail::assertNothingSent();
        $this->assertTrue($this->bans()->isBanned(self::BOT));
    }

    public function test_a_form_sent_too_fast_or_without_its_timestamp_is_a_bot(): void
    {
        $this->account(AlphaAccount::class);

        $this->signIn(['email' => self::EMAIL, FormHoneypot::TIMESTAMP_FIELD => $this->renderedAgo(0)]);
        $this->assertTrue($this->bans()->isBanned(self::BOT));

        $this->bans()->unban(self::BOT);
        $this->signIn(['email' => self::EMAIL, FormHoneypot::TIMESTAMP_FIELD => 'forged']);
        $this->assertTrue($this->bans()->isBanned(self::BOT));

        Mail::assertNothingSent();
    }

    public function test_without_form_traps_the_sign_in_works_as_before(): void
    {
        config([PolygonConfig::HONEYPOT_FORMS => false]);
        $this->account(AlphaAccount::class);

        $this->get(route('polygon.auth.login'))->assertDontSee('name="' . FormHoneypot::TRAP_FIELD . '"', false);
        $this->signIn(['email' => self::EMAIL]);

        Mail::assertSent(LoginCodeMail::class);
    }

    /**
     * @param array<string, string> $data
     *
     * @return \Illuminate\Testing\TestResponse<\Symfony\Component\HttpFoundation\Response>
     */
    private function signIn(array $data): \Illuminate\Testing\TestResponse
    {
        return $this->fromBot()->post(route('alpha.auth.login.store'), $data);
    }

    private function renderedAgo(int $seconds): string
    {
        return $this->app->make(StringEncrypter::class)->encryptString((string) Carbon::now()->subSeconds($seconds)->getTimestamp());
    }

    private function fromBot(): static
    {
        return $this->withServerVariables(['REMOTE_ADDR' => self::BOT]);
    }

    private function bans(): IpBans
    {
        return $this->app->make(IpBans::class);
    }
}
