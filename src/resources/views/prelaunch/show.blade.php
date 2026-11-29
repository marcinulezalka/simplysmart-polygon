{{-- Publiczna strona startowa Polygon (`polygon.home`, Http\Controllers\Prelaunch\ShowPrelaunchController): błyskawica,
która się naładowuje, pęka i ustępuje miejsca formularzowi zapisu — zachowanie w resources/js/prelaunch.js
(`initPrelaunch()`), wygląd w resources/scss/polygon/prelaunch.scss. Bez JS albo z `prefers-reduced-motion` strona
pokazuje od razu formularz (bez animacji) — JS w pełni odpowiada za pokazywanie/chowanie elementów, HTML jest tu
statycznym stanem początkowym widocznym, zanim się wykona. --}}
@inject('themePreference', \Simplysmart\Polygon\View\ColorThemePreference::class)
@inject('fontSizePreference', \Simplysmart\Polygon\View\FontSizePreference::class)
@php
    $icons = \Simplysmart\Polygon\Icons\IconifyCollection::load(\Simplysmart\Polygon\Providers\PolygonServiceProvider::ROOT . '/resources/icons/lucide.json');
    $icon = static fn (string $name, string $class) => $icons->svg($name, ['class' => $class, 'aria-hidden' => 'true', 'focusable' => 'false']);
    $arrowIcons = \Simplysmart\Polygon\Icons\IconifyCollection::load(\Simplysmart\Polygon\Providers\PolygonServiceProvider::ROOT . '/resources/icons/line-md.json');

    $progress = 73;
    $waitSeconds = 15;

    $steps = ['concept' => 25, 'design' => 50, 'build' => 75, 'start' => 100];

    $features = ['zones', 'sign_in', 'dictionaries', 'audit', 'locale', 'standards', 'cookies', 'wcag', 'themes'];
    $chipPositions = [
        'top: 0%; right: 92%', 'top: 7%; left: 92%', 'top: 19%; right: 96%', 'top: 29%; left: 96%',
        'top: 41%; right: 98%', 'top: 51%; left: 96%', 'bottom: 26%; right: 94%', 'bottom: 15%; left: 90%', 'bottom: 2%; right: 84%',
    ];

    $labels = [
        'waitForm' => text('prelaunch.wait.form'),
        'waitPaused' => text('prelaunch.wait.paused'),
        'waitCountdown' => text('prelaunch.wait.countdown', ['seconds' => '%SECONDS%']),
    ];

    $cracks = [
        'M112 165 L118 140 L112 122 L124 96 L120 72 L134 44 L142 18',
        'M112 165 L96 150 L88 132 L72 121 L62 104',
        'M112 165 L90 172 L76 167 L58 184 L42 191',
        'M112 165 L134 156 L150 160 L168 146 L186 136',
        'M112 165 L118 186 L106 210 L112 236 L98 262 L94 296 L80 324',
        'M112 165 L132 184 L138 206 L152 198',
        'M100 158 L106 152 L116 151 L124 156',
    ];

    // Grubość szklanej błyskawicy pod obrotem 3D (bolt-spin, `perspective` w prelaunch.scss): warstwa tylna i przednia
    // niosą pełny rysunek (szkło, poziom cieczy, bąbelki — przednia też rysy), warstwy pośrednie to cienkie „krawędzie”
    // (sam zarys i prostokąt poziomu), żeby bok błyskawicy nie był pusty w połowie obrotu.
    $boltOutline = 'M120 12 L36 196 L100 196 L76 328 L186 132 L122 132 L170 12 Z';
    $edgeDepths = [-21, -18, -15, -12, -9, -6, -3, 0, 3, 6, 9, 12, 15, 18, 21];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="{{ $themePreference->current()->value }}" data-font-size="{{ $fontSizePreference->current()->value }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ text('prelaunch.lead') }}">
    <title>Polygon — {{ text('prelaunch.title_accent') }}</title>
    @packageAssets('polygon', \Simplysmart\Polygon\Theme\ThemeAssets::PRELAUNCH)
</head>
<body class="pg-prelaunch-page">
    <div class="pg-prelaunch" data-pg-prelaunch data-pg-progress="{{ $progress }}" data-pg-wait-seconds="{{ $waitSeconds }}" data-pg-labels="{{ json_encode($labels) }}">
        <header class="pg-prelaunch__header">
            <a href="{{ route('polygon.home') }}" class="pg-prelaunch__brand" aria-label="Polygon — strona główna"><x-polygon::brand-logo style="height:1.75rem;width:auto" /></a>
            <nav class="pg-prelaunch__nav" aria-label="Główna">
                <span class="pg-badge pg-prelaunch__live"><span class="pg-prelaunch__dot" aria-hidden="true"></span>{{ text('prelaunch.badge') }}</span>
            </nav>
        </header>

        <main class="pg-prelaunch__main">
            <section class="pg-prelaunch__intro">
                <span class="pg-prelaunch__eyebrow">{!! $icon('zap', 'pg-icon') !!}{{ text('prelaunch.eyebrow') }}</span>
                <h1 class="pg-prelaunch__title">
                    {{ text('prelaunch.title_before') }} <span class="pg-prelaunch__accent">{{ text('prelaunch.title_accent') }}</span>
                    <span class="pg-prelaunch__pct" aria-live="polite"><span data-pg-prelaunch-pct>0</span><span class="pg-prelaunch__pct-sign">%</span></span>
                </h1>

                <p class="pg-prelaunch__recharge" data-pg-prelaunch-recharge hidden>{!! $icon('zap', 'pg-icon') !!}<span data-pg-prelaunch-recharge-label></span></p>

                <div class="pg-prelaunch__progress" data-pg-prelaunch-progress>
                    <ol class="pg-prelaunch__steps">
                        @foreach ($steps as $step => $at)
                            <li class="pg-prelaunch__step" data-pg-prelaunch-step="{{ $at }}">
                                <span class="pg-prelaunch__step-mark pg-prelaunch__step-mark--done" hidden>{!! $icon('check', 'pg-icon') !!}</span>
                                <span class="pg-prelaunch__step-mark pg-prelaunch__step-mark--todo" aria-hidden="true"></span>
                                <span class="pg-prelaunch__step-label">{{ text('prelaunch.steps.' . $step) }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>

                <p class="pg-prelaunch__lead"><strong>{{ text('prelaunch.lead_strong') }}</strong> {{ text('prelaunch.lead') }}</p>

                <p class="pg-prelaunch__hint">{{ text('prelaunch.hint') }}</p>

                <div class="pg-prelaunch__actions">
                    <button type="button" class="pg-button pg-button--soft" data-pg-prelaunch-cta>{{ text('prelaunch.sign_up_now') }}{!! $arrowIcons->svg('arrow-small-right', ['class' => 'pg-prelaunch__arrow', 'aria-hidden' => 'true', 'focusable' => 'false']) !!}</button>
                </div>
            </section>

            <section class="pg-prelaunch__stage" aria-label="{{ text('prelaunch.stage_aria') }}" data-pg-prelaunch-stage>
                <div class="pg-prelaunch__bolt-wrap" data-pg-prelaunch-bolt>
                    <div class="pg-prelaunch__glow" data-pg-prelaunch-glow aria-hidden="true"></div>
                    <div class="pg-prelaunch__shadow" aria-hidden="true"></div>
                    <div class="pg-prelaunch__bolt">
                        <div class="pg-prelaunch__bolt-spin" data-pg-prelaunch-spin>
                        <svg class="pg-prelaunch__bolt-layer" viewBox="0 0 220 340" style="transform: translateZ(-22px)" aria-hidden="true" focusable="false">
                            <defs>
                                <clipPath id="pgBoltClip"><path d="{{ $boltOutline }}" /></clipPath>
                                <linearGradient id="pgLiquid" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0" stop-color="var(--pg-prelaunch-liquid-light)" />
                                    <stop offset=".5" stop-color="var(--pg-accent)" />
                                    <stop offset="1" stop-color="var(--pg-prelaunch-liquid-dark)" />
                                </linearGradient>
                                <linearGradient id="pgGlass" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0" stop-color="#fff" stop-opacity=".45" />
                                    <stop offset=".5" stop-color="#fff" stop-opacity=".1" />
                                    <stop offset="1" stop-color="#fff" stop-opacity=".3" />
                                </linearGradient>
                            </defs>
                            <path class="pg-prelaunch__bolt-glass" d="{{ $boltOutline }}" fill="url(#pgGlass)" />
                            <g clip-path="url(#pgBoltClip)">
                                <g data-pg-prelaunch-level>
                                    <path class="pg-prelaunch__wave-back" d="M-220 4 Q-165 -8 -110 4 T0 4 T110 4 T220 4 T330 4 T440 4 V420 H-220 Z" />
                                    <path class="pg-prelaunch__wave" d="M-220 0 Q-165 12 -110 0 T0 0 T110 0 T220 0 T330 0 T440 0 V420 H-220 Z" fill="url(#pgLiquid)" />
                                    <circle class="pg-prelaunch__bubble" cx="96" cy="120" r="3" />
                                    <circle class="pg-prelaunch__bubble pg-prelaunch__bubble--2" cx="128" cy="140" r="2" />
                                    <circle class="pg-prelaunch__bubble pg-prelaunch__bubble--3" cx="110" cy="160" r="2.5" />
                                    <circle class="pg-prelaunch__bubble pg-prelaunch__bubble--4" cx="140" cy="110" r="1.6" />
                                </g>
                            </g>
                            <path class="pg-prelaunch__bolt-outline" d="{{ $boltOutline }}" />
                        </svg>

                        @foreach ($edgeDepths as $z)
                            <svg class="pg-prelaunch__bolt-layer pg-prelaunch__bolt-layer--edge @if (abs($z) === 21) pg-prelaunch__bolt-layer--edge-bright @endif" viewBox="0 0 220 340" style="transform: translateZ({{ $z }}px)" aria-hidden="true" focusable="false">
                                <path class="pg-prelaunch__bolt-edge-glass" d="{{ $boltOutline }}" />
                                <g clip-path="url(#pgBoltClip)">
                                    <rect class="pg-prelaunch__bolt-edge-fill" data-pg-prelaunch-level-edge x="0" width="220" height="420" />
                                </g>
                            </svg>
                        @endforeach

                        <svg class="pg-prelaunch__bolt-layer pg-prelaunch__bolt-layer--anchor" viewBox="0 0 220 340" style="transform: translateZ(22px)" aria-hidden="true" focusable="false">
                            <path class="pg-prelaunch__bolt-glass" d="{{ $boltOutline }}" fill="url(#pgGlass)" />
                            <g clip-path="url(#pgBoltClip)">
                                <g data-pg-prelaunch-level>
                                    <path class="pg-prelaunch__wave-back" d="M-220 4 Q-165 -8 -110 4 T0 4 T110 4 T220 4 T330 4 T440 4 V420 H-220 Z" />
                                    <path class="pg-prelaunch__wave" d="M-220 0 Q-165 12 -110 0 T0 0 T110 0 T220 0 T330 0 T440 0 V420 H-220 Z" fill="url(#pgLiquid)" />
                                    <circle class="pg-prelaunch__bubble" cx="96" cy="120" r="3" />
                                    <circle class="pg-prelaunch__bubble pg-prelaunch__bubble--2" cx="128" cy="140" r="2" />
                                    <circle class="pg-prelaunch__bubble pg-prelaunch__bubble--3" cx="110" cy="160" r="2.5" />
                                    <circle class="pg-prelaunch__bubble pg-prelaunch__bubble--4" cx="140" cy="110" r="1.6" />
                                </g>
                            </g>
                            <path class="pg-prelaunch__bolt-outline" d="{{ $boltOutline }}" />
                            <path class="pg-prelaunch__bolt-highlight pg-prelaunch__bolt-highlight--strong" d="M118 30 L58 166" />
                            <path class="pg-prelaunch__bolt-highlight" d="M160 26 L132 92" />
                            <g class="pg-prelaunch__cracks" data-pg-prelaunch-crack clip-path="url(#pgBoltClip)" fill="none" stroke-linecap="round" stroke-linejoin="round">
                                @foreach ($cracks as $crack)
                                    <path class="pg-prelaunch__crack-line" d="{{ $crack }}" />
                                @endforeach
                                @foreach ($cracks as $crack)
                                    <path class="pg-prelaunch__crack-highlight" d="{{ $crack }}" />
                                @endforeach
                                <circle cx="112" cy="165" r="4" stroke="none" fill="#fff" />
                            </g>
                        </svg>
                        </div>
                    </div>

                    <div class="pg-prelaunch__chips">
                        @foreach ($features as $i => $key)
                            <button type="button" class="pg-prelaunch__chip" data-pg-prelaunch-chip style="{{ $chipPositions[$i] }}" aria-expanded="false">
                                <span class="pg-prelaunch__chip-head">
                                    <span class="pg-prelaunch__chip-tick">{!! $icon('check', 'pg-icon') !!}</span>
                                    {{ text('prelaunch.features.' . $key . '.title') }}
                                </span>
                                <span class="pg-prelaunch__chip-desc" data-pg-prelaunch-chip-desc hidden>{{ text('prelaunch.features.' . $key . '.description') }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <form class="pg-prelaunch__form" data-pg-prelaunch-form hidden method="post" action="{{ route('polygon.prelaunch.sign-up') }}">
                    @csrf
                    <div class="pg-prelaunch__form-head">
                        <span class="pg-prelaunch__form-icon">{!! $icon('mail', 'pg-icon') !!}</span>
                        <div class="pg-prelaunch__form-titles">
                            <h2>{{ text('prelaunch.form.title') }}</h2>
                            <p>{{ text('prelaunch.form.subtitle') }}</p>
                        </div>
                        <button type="button" class="pg-prelaunch__close" data-pg-prelaunch-close aria-label="{{ text('prelaunch.form.close') }}">{!! $icon('x', 'pg-icon') !!}</button>
                    </div>
                    <div class="pg-prelaunch__form-wait">
                        <span data-pg-prelaunch-wait-label>{{ text('prelaunch.wait.form') }}</span>
                        <span class="pg-prelaunch__form-wait-bar" aria-hidden="true"><span data-pg-prelaunch-wait-fill style="width: 100%"></span></span>
                    </div>
                    <div class="pg-prelaunch__form-content">
                        <div class="pg-prelaunch__form-body">
                            <div class="pg-sign-in__field">
                                <label class="pg-sign-in__label" for="pg-prelaunch-email">{{ text('prelaunch.form.email') }}</label>
                                <div class="pg-sign-in__control pg-sign-in__control--icon" data-pg-prelaunch-email-control>
                                    <span class="pg-sign-in__icon" aria-hidden="true">{!! $icon('mail', 'pg-icon') !!}</span>
                                    <input class="pg-input" type="email" id="pg-prelaunch-email" name="email" required placeholder="{{ text('prelaunch.form.email_placeholder') }}" autocomplete="email" aria-describedby="pg-prelaunch-email-error">
                                    <span class="pg-sign-in__alert" data-pg-prelaunch-email-alert hidden aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" focusable="false"><path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3M12 9v4m0 4h.01" /></svg></span>
                                </div>
                                <p class="pg-sign-in__error" id="pg-prelaunch-email-error" data-pg-prelaunch-email-error hidden role="alert"></p>
                            </div>
                            <fieldset class="pg-prelaunch__apps">
                                <legend>{{ text('prelaunch.form.apps_legend') }}</legend>
                                <div class="pg-prelaunch__apps-grid">
                                    @foreach (\Simplysmart\Polygon\Prelaunch\PrelaunchApp::cases() as $app)
                                        <label class="pg-prelaunch__app">
                                            <input type="checkbox" name="apps[]" value="{{ $app->value }}" class="pg-prelaunch__app-input">
                                            <span class="pg-prelaunch__app-check" aria-hidden="true">{!! $icon('check', 'pg-icon') !!}</span>
                                            <span class="pg-prelaunch__app-icon">{!! $icon($app->icon(), 'pg-icon') !!}</span>
                                            <span class="pg-prelaunch__app-text">
                                                <span class="pg-prelaunch__app-name">{{ $app->label() }}</span>
                                                <span class="pg-prelaunch__app-desc">{{ $app->description() }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </fieldset>
                            <p class="pg-prelaunch__privacy">{{ text('prelaunch.form.privacy_note') }}</p>
                        </div>
                        <p class="pg-field__error" data-pg-prelaunch-error hidden role="alert">{{ text('prelaunch.error') }}</p>
                    </div>
                    <div class="pg-prelaunch__form-foot">
                        <button type="button" class="pg-prelaunch__cancel" data-pg-prelaunch-close>{{ text_action('cancel') }}</button>
                        <button type="submit" class="pg-button pg-button--soft" data-pg-prelaunch-submit>{!! $icon('check', 'pg-icon') !!}{{ text('prelaunch.form.submit') }}</button>
                    </div>
                </form>

                <div class="pg-prelaunch__sent" data-pg-prelaunch-sent hidden role="status">
                    <div class="pg-prelaunch__sent-content">
                        <div class="pg-prelaunch__sent-head">
                            <span class="pg-prelaunch__sent-icon">{!! $icon('check', 'pg-icon') !!}</span>
                            <div>
                                <h2>{{ text('prelaunch.sent.title') }}</h2>
                                <p>{{ text('prelaunch.sent.subtitle') }}</p>
                            </div>
                        </div>
                        <p class="pg-prelaunch__sent-body">{{ text('prelaunch.sent.body') }}</p>
                    </div>
                </div>
            </section>
        </main>

        <footer class="pg-prelaunch__footer">
            <span>{{ text('prelaunch.footer.copyright') }}</span>
            <span class="pg-prelaunch__credit">
                {{ text('prelaunch.footer.built_by') }}
                <a href="{{ url('/') }}" aria-label="Simplysmart — strona główna"><x-polygon::simplysmart-logo /></a>
            </span>
        </footer>

        <div class="pg-prelaunch__consent" data-pg-prelaunch-consent hidden role="region" aria-label="{{ text('prelaunch.consent.aria') }}">
            <span class="pg-prelaunch__consent-icon">{!! $icon('cookie', 'pg-icon') !!}</span>
            <p class="pg-prelaunch__consent-text">{{ text('prelaunch.consent.text') }}</p>
            <div class="pg-prelaunch__consent-actions">
                <button type="button" class="pg-prelaunch__cancel" data-pg-prelaunch-consent-reject>{{ text('prelaunch.consent.reject') }}</button>
                <button type="button" class="pg-button pg-button--soft" data-pg-prelaunch-consent-accept>{{ text('prelaunch.consent.accept') }}</button>
            </div>
        </div>
    </div>
</body>
</html>
