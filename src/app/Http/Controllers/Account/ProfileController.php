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

namespace Simplysmart\Polygon\Http\Controllers\Account;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Redirector;
use Illuminate\Validation\Rule;
use Simplysmart\Polygon\Contracts\CurrentAccount;
use Simplysmart\Polygon\Contracts\CurrentZone;
use Simplysmart\Polygon\Http\AccountRoutes;
use Simplysmart\Polygon\Http\StatusMessage;
use Simplysmart\Polygon\Localization\PackageText;
use Simplysmart\Polygon\Profile\AccountAppearance;
use Simplysmart\Polygon\Profile\AccountAvatar;
use Simplysmart\Polygon\Profile\AccountLocale;
use Simplysmart\Polygon\Profile\AccountProfile;
use Simplysmart\Polygon\Profile\AvatarColor;
use Simplysmart\Polygon\View\ColorThemePreference;
use Simplysmart\Polygon\View\FontSizePreference;
use Simplysmart\Polygon\Zones\ZoneView;

/**
 * Profil zalogowanego konta (ekran ZoneView::Profile strefy): imię i nazwisko, adres e-mail (tylko do odczytu), kolor
 * i zdjęcie awatara (AvatarController), wygląd konta (AppearanceController) oraz język interfejsu, gdy włączonych jest kilka. Zapis z nowym językiem wraca
 * na profil już w tym języku (Http\Middleware\ApplyAccountLocale).
 */
final readonly class ProfileController
{
    public const string NAME = 'name';

    public const string COLOR = 'avatar_color';

    public const string LOCALE = 'locale';

    private const int NAME_MAX_LENGTH = 255;

    public function __construct(
        private CurrentZone $zone,
        private CurrentAccount $account,
        private AccountProfile $profile,
        private AccountLocale $locale,
        private ViewFactory $views,
        private Redirector $redirect,
    ) {}

    public function show(AccountAvatar $avatars, AccountAppearance $appearance, ColorThemePreference $theme, FontSizePreference $fontSize): View
    {
        $zone = $this->zone->get();
        $account = $this->account->require();

        return $this->views->make($zone->view(ZoneView::Profile), [
            'zone' => $zone,
            'account' => $account,
            'avatar' => $this->profile->avatar($zone, $account),
            'hasPhoto' => $avatars->has($account),
            'color' => $this->profile->color($account),
            'colors' => AvatarColor::cases(),
            'locales' => $this->locale->isSelectable() ? $this->locale->choices() : [],
            'currentLocale' => $this->locale->of($account),
            'defaultLocale' => $this->locale->defaultName(),
            'theme' => $theme->current(),
            'fontSize' => $fontSize->current(),
            'hasAppearance' => $appearance->theme($account) !== null || $appearance->fontSize($account) !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $locales = $this->locale->isSelectable() ? array_keys($this->locale->choices()) : [];
        $validated = $request->validate([
            self::NAME => ['required', 'string', 'max:' . self::NAME_MAX_LENGTH],
            self::COLOR => ['required', 'string', Rule::enum(AvatarColor::class)],
            self::LOCALE => ['nullable', 'string', Rule::in($locales)],
        ], [], PackageText::attributes('account.profile.fields', [self::NAME, self::COLOR, self::LOCALE]));
        $locale = $validated[self::LOCALE] ?? null;

        $this->profile->update(
            $this->account->require(),
            trim(is_string($validated[self::NAME]) ? $validated[self::NAME] : ''),
            AvatarColor::from(is_string($validated[self::COLOR]) ? $validated[self::COLOR] : ''),
            is_string($locale) && $locale !== '' ? $locale : null,
        );

        return $this->redirect->route($this->zone->get()->routeName(AccountRoutes::PROFILE))
            ->with(StatusMessage::KEY, PackageText::get('account.profile.saved', [], is_string($locale) && $locale !== '' ? $locale : null));
    }
}
