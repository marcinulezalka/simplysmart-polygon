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

namespace Tests\Feature;

use App\Models\PrelaunchSignup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrelaunchSignupTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_renders(): void
    {
        $this->get(route('prelaunch'))
            ->assertOk()
            ->assertSee('Budujemy Twoją', false)
            ->assertSee('name="apps[]"', false);
    }

    public function test_json_signup_is_stored(): void
    {
        $this->postJson(route('prelaunch.store'), [
            'email' => '  Jan@Example.com ',
            'apps' => ['simplyQ', 'planner'],
        ])->assertCreated()->assertJson(['status' => 'ok']);

        $signup = PrelaunchSignup::sole();
        $this->assertSame('jan@example.com', $signup->email);
        $this->assertSame(['simplyQ', 'planner'], $signup->apps);
    }

    public function test_same_email_updates_instead_of_duplicating(): void
    {
        $this->postJson(route('prelaunch.store'), ['email' => 'jan@example.com', 'apps' => ['simplyQ']]);
        $this->postJson(route('prelaunch.store'), ['email' => 'JAN@example.com', 'apps' => ['service']])->assertCreated();

        $this->assertSame(1, PrelaunchSignup::count());
        $this->assertSame(['service'], PrelaunchSignup::sole()->apps);
    }

    public function test_validation_errors_are_returned_as_json(): void
    {
        $this->postJson(route('prelaunch.store'), ['email' => 'to-nie-email', 'apps' => ['nieznany']])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'apps.0']);

        $this->assertSame(0, PrelaunchSignup::count());
    }

    public function test_plain_post_redirects_with_success_flag(): void
    {
        $this->post(route('prelaunch.store'), ['email' => 'ola@example.com'])
            ->assertRedirect(route('prelaunch') . '#zapis')
            ->assertSessionHas('prelaunch_subscribed', true);

        $this->get(route('prelaunch'))->assertSee('data-initial="sent"', false);
    }
}
