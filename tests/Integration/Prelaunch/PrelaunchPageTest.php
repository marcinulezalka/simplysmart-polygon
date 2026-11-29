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

namespace Simplysmart\Polygon\Tests\Integration\Prelaunch;

use Illuminate\Support\Facades\Mail;
use Simplysmart\Polygon\Mail\PrelaunchSignUpMail;
use Simplysmart\Polygon\Support\PolygonConfig;
use Tests\TestCase;

/**
 * Publiczna strona startowa Polygon (`polygon.home`, `public.php`): dostępna bez logowania, i jej formularz zapisu
 * (`polygon.prelaunch.sign-up`) — walidacja oraz powiadomienie skrzynki wsparcia (Mail\PrelaunchSignUpMail).
 */
class PrelaunchPageTest extends TestCase
{
    public function test_the_page_is_public_and_shows_the_sign_up_form(): void
    {
        $this->app->setLocale('pl');

        $response = $this->get(route('polygon.home'));

        $response->assertOk();
        $response->assertSee('Buduję Twoją');
        $response->assertSee('SimplyQ');
        $response->assertSee(route('polygon.prelaunch.sign-up'), false);
    }

    public function test_sign_up_notifies_the_support_mailbox(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), [
            'email' => 'visitor@example.com',
            'apps' => ['simplyQ', 'planner'],
        ]);

        $response->assertOk();
        $response->assertJson(['ok' => true]);

        Mail::assertQueued(PrelaunchSignUpMail::class, function (PrelaunchSignUpMail $mail): bool {
            return $mail->hasTo(config()->string(PolygonConfig::PRELAUNCH_NOTIFY_EMAIL))
                && $mail->email === 'visitor@example.com'
                && $mail->apps === ['SimplyQ', 'Planer produkcyjny'];
        });
    }

    public function test_sign_up_rejects_an_invalid_email(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), ['email' => 'not-an-email']);

        $response->assertStatus(422);
        Mail::assertNothingSent();
    }

    public function test_sign_up_rejects_an_unknown_app(): void
    {
        Mail::fake();

        $response = $this->postJson(route('polygon.prelaunch.sign-up'), [
            'email' => 'visitor@example.com',
            'apps' => ['not-a-real-app'],
        ]);

        $response->assertStatus(422);
        Mail::assertNothingSent();
    }
}
