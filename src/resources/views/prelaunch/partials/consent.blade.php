{{-- Zgoda na pliki cookies stron startowych Polygon (fiszka „Cookies Consent 2.0”): pasek przy pierwszej wizycie i okno
„Ustawienia cookies” z kategoriami (Consent\ConsentCategory) — zachowanie w resources/js/cookie-consent.js
(`initCookieConsent()`), wybór w ciasteczku Consent\ConsentCookie, stan zgody w Google Consent Mode v2 (`dataLayer`).
Bez JS pasek i okno zostają ukryte: bez skryptu żadne cookies poza niezbędnymi nie powstają. Wymaga `$icon` z widoku. --}}
@php
    $consentPolicyUrl = route(\Simplysmart\Polygon\Prelaunch\LegalDocument::Cookies->routeName());
@endphp
<div class="pg-prelaunch__consent-root" data-pg-consent
     data-pg-consent-cookie="{{ \Simplysmart\Polygon\Consent\ConsentCookie::NAME }}"
     data-pg-consent-version="{{ \Simplysmart\Polygon\Consent\ConsentCookie::VERSION }}"
     data-pg-consent-days="{{ \Simplysmart\Polygon\Consent\ConsentCookie::LIFETIME_DAYS }}"
     data-pg-consent-categories="{{ json_encode(\Simplysmart\Polygon\Consent\ConsentCategory::scriptConfig()) }}"
     data-pg-consent-record="{{ route('polygon.consent.record') }}"
     data-pg-consent-token="{{ csrf_token() }}"
     data-pg-consent-saved="{{ text('prelaunch.consent.saved') }}">
    <div class="pg-prelaunch__consent" data-pg-consent-bar hidden role="region" aria-label="{{ text('prelaunch.consent.aria') }}">
        <span class="pg-prelaunch__consent-icon">{!! $icon('cookie', 'pg-icon') !!}</span>
        <p class="pg-prelaunch__consent-text">{{ text('prelaunch.consent.text') }} <a href="{{ $consentPolicyUrl }}">{{ text('prelaunch.consent.policy_link') }}</a>.</p>
        <div class="pg-prelaunch__consent-actions">
            <button type="button" class="pg-prelaunch__cancel" data-pg-consent-open hidden>{!! $icon('settings-2', 'pg-icon') !!}{{ text('prelaunch.consent.settings') }}</button>
            <button type="button" class="pg-prelaunch__cancel" data-pg-consent-reject>{{ text('prelaunch.consent.reject') }}</button>
            <button type="button" class="pg-button" data-pg-consent-accept>{{ text('prelaunch.consent.accept') }}</button>
        </div>
    </div>

    <dialog class="pg-prelaunch__consent-dialog" data-pg-consent-dialog aria-labelledby="pg-consent-title" aria-describedby="pg-consent-subtitle">
        <form method="dialog" class="pg-prelaunch__form pg-prelaunch__consent-panel" data-pg-consent-form>
            <div class="pg-prelaunch__form-head">
                <span class="pg-prelaunch__form-icon">{!! $icon('cookie', 'pg-icon') !!}</span>
                <div class="pg-prelaunch__form-titles">
                    <h2 id="pg-consent-title">{{ text('prelaunch.consent.dialog_title') }}</h2>
                    <p id="pg-consent-subtitle">{{ text('prelaunch.consent.dialog_subtitle') }}</p>
                </div>
                <button type="button" class="pg-prelaunch__close" data-pg-consent-close aria-label="{{ text('prelaunch.consent.close') }}">{!! $icon('x', 'pg-icon') !!}</button>
            </div>
            <div class="pg-prelaunch__form-wait">
                <span>{{ text('prelaunch.consent.dialog_strip') }}</span>
            </div>
            <div class="pg-prelaunch__form-content">
                <div class="pg-prelaunch__form-body">
                    <fieldset class="pg-prelaunch__apps">
                        <legend>{{ text('prelaunch.consent.dialog_intro') }}</legend>
                        <div class="pg-prelaunch__apps-grid">
                            @foreach (\Simplysmart\Polygon\Consent\ConsentCategory::cases() as $category)
                                <label class="pg-prelaunch__app @if ($category->isRequired()) pg-prelaunch__app--locked @endif">
                                    <input type="checkbox" class="pg-prelaunch__app-input" value="{{ $category->value }}" data-pg-consent-category @if ($category->isRequired()) checked disabled @endif>
                                    <span class="pg-prelaunch__app-check" aria-hidden="true">{!! $icon('check', 'pg-icon') !!}</span>
                                    <span class="pg-prelaunch__app-icon">{!! $icon($category->icon(), 'pg-icon') !!}</span>
                                    <span class="pg-prelaunch__app-text">
                                        <span class="pg-prelaunch__app-name">{{ $category->label() }}@if ($category->isRequired()) <span class="pg-prelaunch__consent-always">· {{ text('prelaunch.consent.always_on') }}</span>@endif</span>
                                        <span class="pg-prelaunch__app-desc">{{ $category->description() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    <p class="pg-prelaunch__privacy">{{ text('prelaunch.consent.browser_note') }} <a href="{{ $consentPolicyUrl }}#browser">{{ text('prelaunch.consent.browser_link') }}</a>.</p>
                </div>
            </div>
            <div class="pg-prelaunch__form-foot">
                <button type="button" class="pg-prelaunch__cancel" data-pg-consent-reject>{{ text('prelaunch.consent.reject_all') }}</button>
                <button type="button" class="pg-button pg-button--outlined" data-pg-consent-accept>{{ text('prelaunch.consent.accept_all') }}</button>
                <button type="submit" class="pg-button" data-pg-consent-save>{!! $icon('check', 'pg-icon') !!}{{ text('prelaunch.consent.save') }}</button>
            </div>
        </form>
    </dialog>

    <p class="pg-prelaunch__sr-only" data-pg-consent-status role="status"></p>
</div>
