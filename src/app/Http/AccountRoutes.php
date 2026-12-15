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

namespace Simplysmart\Polygon\Http;

use Illuminate\Routing\Router;
use Simplysmart\Polygon\Http\Controllers\Account\AppearanceController;
use Simplysmart\Polygon\Http\Controllers\Account\AvatarController;
use Simplysmart\Polygon\Http\Controllers\Account\FloatingPanelController;
use Simplysmart\Polygon\Http\Controllers\Account\OrganizationDefaultController;
use Simplysmart\Polygon\Http\Controllers\Account\OrganizationSwitchController;
use Simplysmart\Polygon\Http\Controllers\Account\PinChangeController;
use Simplysmart\Polygon\Http\Controllers\Account\ProfileController;
use Simplysmart\Polygon\Http\Controllers\Account\RecoveryEmailController;
use Simplysmart\Polygon\Http\Controllers\Account\ScannerController;
use Simplysmart\Polygon\Http\Controllers\Account\ScreenLockController;
use Simplysmart\Polygon\Http\Controllers\Account\SecurityController;
use Simplysmart\Polygon\Auth\Devices\PeripheralApproval;
use Simplysmart\Polygon\Http\Controllers\Account\TrustedDeviceController;
use Simplysmart\Polygon\Http\Controllers\Account\TrustedPeripheralController;
use Simplysmart\Polygon\Zones\AccessTier;
use Simplysmart\Polygon\Zones\ZoneDefinition;
use Simplysmart\Polygon\Zones\ZonePermission;
use Simplysmart\Polygon\Zones\ZoneView;

/**
 * Trasy konta zalogowanego w strefie (poziom Authenticated, pod `account/`): przełączenie organizacji kontekstu, blokada
 * i odblokowanie ekranu oraz strona
 * bezpieczeństwa — zmiana PIN-u, zapasowy adres e-mail, w strefie z zaufanymi urządzeniami ich odwołanie i wylogowanie
 * wszędzie, a w niej urządzenia peryferyjne stacji (dawne `pin` i `devices` przekierowują do sekcji strony). Każda zmiana ma limit `polygon.sign-in`. Adres
 * strony bezpieczeństwa to `auth.security_path` strefy (Auth\ZoneAuthSettings, domyślnie `security`) — nazwa trasy
 * (self::SECURITY) zostaje ta sama niezależnie od adresu, więc wszystkie odesłania do niej (ta klasa, nawigacja
 * stref, maile o nowym zaufanym urządzeniu) nie potrzebują zmian przy jego nadpisaniu.
 */
final readonly class AccountRoutes
{
    public const string PIN = 'account.pin';

    public const string PIN_CODE = 'account.pin.code';

    /** Pierwszy PIN konta zalogowanego bez PIN-u (POST, PinChangeController::define(), Auth\DefinePin). */
    public const string PIN_DEFINE = 'account.pin.define';

    public const string PIN_UPDATE = 'account.pin.update';

    /** Reset PIN-u obecnym PIN-em i wylogowanie (DELETE, PinChangeController::reset()); nowy PIN przy logowaniu. */
    public const string PIN_RESET = 'account.pin.reset';

    /** Zapasowy adres e-mail: kod na nowy adres, potwierdzenie, usunięcie (sekcja `#recovery`). */
    public const string RECOVERY_EMAIL_CODE = 'account.recovery-email.code';

    public const string RECOVERY_EMAIL_UPDATE = 'account.recovery-email.update';

    public const string RECOVERY_EMAIL_DESTROY = 'account.recovery-email.destroy';

    public const string DEVICES = 'account.devices';

    public const string DEVICES_REVOKE = 'account.devices.revoke';

    public const string DEVICES_REVOKE_ALL = 'account.devices.revoke-all';

    /** Urządzenia peryferyjne stacji (Http\Controllers\Account\TrustedPeripheralController): zgłoszenie na bieżącej
     * stacji (POST), zatwierdzenie (PUT, uprawnienie Auth\Devices\PeripheralApproval::PERMISSION) i usunięcie (DELETE). */
    public const string PERIPHERALS_STORE = 'account.devices.peripherals.store';

    public const string PERIPHERALS_APPROVE = 'account.devices.peripherals.approve';

    public const string PERIPHERALS_DESTROY = 'account.devices.peripherals.destroy';

    /** Skaner dokumentów: strony z zatwierdzonej kamery stacji → PDF (POST, Http\Controllers\Account\ScannerController).
     * Bez limitu `polygon.sign-in` (20 żądań na minutę na IP strefy wyczerpałoby kilka stacji za jednym NAT-em); dostęp
     * ogranicza zatwierdzona kamera stacji. */
    public const string SCANNER = 'account.scanner';

    /** Strona bezpieczeństwa: PIN, zapasowy adres, zaufane urządzenia, wylogowanie wszędzie. */
    public const string SECURITY = 'account.security';

    /** Blokada ekranu (POST), ekran PIN-u i odblokowanie (Http\Controllers\Account\ScreenLockController). */
    public const string LOCK = 'account.lock';

    public const string UNLOCK = 'account.unlock';

    public const string UNLOCK_STORE = 'account.unlock.store';

    public const string SIGN_OUT_EVERYWHERE = 'account.security.sign-out-everywhere';

    /** Przełączenie organizacji kontekstu konta (POST, Http\Controllers\Account\OrganizationSwitchController). */
    public const string ORGANIZATION_SWITCH = 'account.organization.switch';

    /** Zapis domyślnej organizacji kontekstu konta po zalogowaniu (POST, Http\Controllers\Account\OrganizationDefaultController). */
    public const string ORGANIZATION_DEFAULT = 'account.organization.default';

    /** Zapis położenia pływającego panelu akcji konta (PUT, Http\Controllers\Account\FloatingPanelController). */
    public const string FLOATING_PANEL = 'account.floating-panel';

    /** Profil konta (GET, PUT; tylko strefa z widokiem ZoneView::Profile, Http\Controllers\Account\ProfileController). */
    public const string PROFILE = 'account.profile';

    public const string PROFILE_UPDATE = 'account.profile.update';

    /** Awatar konta w każdej strefie: podgląd zdjęcia właściciela (GET) i zapis inicjałów, koloru i zdjęcia (PUT;
     * Http\Controllers\Account\AvatarController). Formularz stoi na profilu strefy (jej własnym albo ZoneView::Profile). */
    public const string AVATAR = 'account.avatar';

    public const string AVATAR_UPDATE = 'account.avatar.update';

    /** Wygląd zapisany na koncie: tryb kolorów i rozmiar tekstu (PUT, JSON albo formularz; DELETE — powrót do ciasteczek). */
    public const string APPEARANCE = 'account.appearance';

    public const string APPEARANCE_RESET = 'account.appearance.reset';

    /** Kotwice sekcji strony bezpieczeństwa (`#pin`, `#devices`, `#recovery`, `#lock`). */
    public const string SECTION_PIN = 'pin';

    public const string SECTION_DEVICES = 'devices';

    public const string SECTION_RECOVERY = 'recovery';

    public const string SECTION_LOCK = 'lock';

    /** Sekcje, które strefa może przenieść na własną stronę (`auth.security_pages`, SecurityPage). */
    public const array SECTIONS = [self::SECTION_PIN, self::SECTION_RECOVERY, self::SECTION_DEVICES];

    private const string PREFIX = 'account';

    public function __construct(
        private Router $router,
    ) {}

    public function register(ZoneDefinition $zone): void
    {
        $throttle = 'throttle:' . SignInRoutes::THROTTLE;
        $securityPath = $zone->auth()->securityPath;

        $this->router->middleware(AccessTier::Authenticated->middleware($zone))->prefix(self::PREFIX)->group(function () use ($zone, $throttle, $securityPath): void {
            $this->router->post('lock', [ScreenLockController::class, 'lock'])->name(self::LOCK);
            $this->router->get('unlock', [ScreenLockController::class, 'show'])->name(self::UNLOCK);
            $this->router->post('unlock', [ScreenLockController::class, 'unlock'])->middleware($throttle)->name(self::UNLOCK_STORE);

            $this->router->post('organization', OrganizationSwitchController::class)->name(self::ORGANIZATION_SWITCH);
            $this->router->post('organization/default', OrganizationDefaultController::class)->name(self::ORGANIZATION_DEFAULT);
            $this->router->put('floating-panel', FloatingPanelController::class)->name(self::FLOATING_PANEL);
            $this->router->put('appearance', [AppearanceController::class, 'update'])->name(self::APPEARANCE);
            $this->router->get('avatar', [AvatarController::class, 'show'])->name(self::AVATAR);
            $this->router->put('avatar', [AvatarController::class, 'update'])->middleware($throttle)->name(self::AVATAR_UPDATE);
            $this->router->delete('appearance', [AppearanceController::class, 'destroy'])->name(self::APPEARANCE_RESET);
            $this->router->get($securityPath, [SecurityController::class, 'show'])->name(self::SECURITY);
            $this->router->delete($securityPath . '/sessions', [SecurityController::class, 'signOutEverywhere'])->middleware($throttle)->name(self::SIGN_OUT_EVERYWHERE);
            $this->router->get('pin', [SecurityController::class, 'section'])->defaults('section', self::SECTION_PIN)->name(self::PIN);
            $this->router->post('pin/code', [PinChangeController::class, 'sendCode'])->middleware($throttle)->name(self::PIN_CODE);
            $this->router->post('pin', [PinChangeController::class, 'define'])->middleware($throttle)->name(self::PIN_DEFINE);
            $this->router->put('pin', [PinChangeController::class, 'update'])->middleware($throttle)->name(self::PIN_UPDATE);
            $this->router->delete('pin', [PinChangeController::class, 'reset'])->middleware($throttle)->name(self::PIN_RESET);
            $this->router->post('recovery-email/code', [RecoveryEmailController::class, 'sendCode'])->middleware($throttle)->name(self::RECOVERY_EMAIL_CODE);
            $this->router->put('recovery-email', [RecoveryEmailController::class, 'update'])->middleware($throttle)->name(self::RECOVERY_EMAIL_UPDATE);
            $this->router->delete('recovery-email', [RecoveryEmailController::class, 'destroy'])->middleware($throttle)->name(self::RECOVERY_EMAIL_DESTROY);

            if ($zone->hasView(ZoneView::Profile)) {
                $this->router->get('profile', [ProfileController::class, 'show'])->name(self::PROFILE);
                $this->router->put('profile', [ProfileController::class, 'update'])->name(self::PROFILE_UPDATE);
            }

            if ($zone->auth()->trustedDevicesEnabled) {
                $this->router->get('devices', [SecurityController::class, 'section'])->defaults('section', self::SECTION_DEVICES)->name(self::DEVICES);
                $this->router->delete('devices', [TrustedDeviceController::class, 'destroyAll'])->middleware($throttle)->name(self::DEVICES_REVOKE_ALL);
                $this->router->delete('devices/{device}', [TrustedDeviceController::class, 'destroy'])->middleware($throttle)->name(self::DEVICES_REVOKE);
                $this->router->post('devices/peripherals', [TrustedPeripheralController::class, 'store'])->middleware($throttle)->name(self::PERIPHERALS_STORE);
                $this->router->put('devices/peripherals/{peripheral}/approval', [TrustedPeripheralController::class, 'approve'])->middleware([$throttle, ZonePermission::middleware(PeripheralApproval::PERMISSION)])->name(self::PERIPHERALS_APPROVE);
                $this->router->delete('devices/peripherals/{peripheral}', [TrustedPeripheralController::class, 'destroy'])->middleware($throttle)->name(self::PERIPHERALS_DESTROY);
                $this->router->post('scanner', [ScannerController::class, 'store'])->name(self::SCANNER);
            }
        });
    }
}
