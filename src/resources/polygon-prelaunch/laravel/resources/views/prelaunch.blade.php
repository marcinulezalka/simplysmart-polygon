<!doctype html>
<html lang="pl">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Polygon — budujemy Twoją przestrzeń</title>
  <meta name="description" content="Polygon — jeden core, wiele możliwości. Łącz moduły w spójną całość i buduj narzędzia dopasowane do własnych potrzeb. Start: grudzień 2026.">
  <meta property="og:title" content="Polygon — budujemy Twoją przestrzeń">
  <meta property="og:description" content="Jeden core, wiele możliwości. Start: grudzień 2026.">
  <meta name="theme-color" content="#EEF1F2">
  <link rel="icon" href="{{ asset('prelaunch/') }}/img/favicon.svg" type="image/svg+xml">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&amp;family=Space+Grotesk:wght@500;600;700&amp;display=swap">
  <link rel="stylesheet" href="{{ asset('prelaunch/') }}/css/prelaunch.css">
</head>
<body>
<div class="pg-page">

  <header class="pg-wrap pg-header">
    <a class="pg-logo" href="./" aria-label="Polygon — strona główna"><img src="{{ asset('prelaunch/') }}/img/polygon-logo.svg" alt="Polygon" width="145" height="34"></a>
    <nav class="pg-nav" aria-label="Główna">
      <span class="pg-pill"><span class="pg-dot" aria-hidden="true"></span>Prelaunch</span>
      <button type="button" class="pg-ghost" data-pg-open>Zapisz się</button>
    </nav>
  </header>

  <main class="pg-wrap pg-hero">
    <section class="pg-intro">
      <span class="pg-eyebrow"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 2 4 14h7l-1 8 9-12h-7l1-8z"/></svg>Start: grudzień 2026</span>
      <h1 class="pg-h1">Budujemy Twoją <em>przestrzeń</em></h1>
      <p class="pg-lead"><strong>Jeden core, wiele możliwości.</strong> Łącz moduły w spójną całość i buduj narzędzia dopasowane do własnych potrzeb, bez zbędnych funkcji i kompromisów.</p>

      <div class="pg-progress">
        <div class="pg-counter">
          <div class="pg-pct" aria-hidden="true"><span data-pg-pct>0</span><small>%</small></div>
          <div class="pg-status" role="status" data-pg-status>Ładowanie premiery…</div>
        </div>
        <ol class="pg-steps" data-pg-steps>
          <li data-at="25"><span class="pg-step-dot"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Koncepcja</li>
          <li data-at="50"><span class="pg-step-dot"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Projekt</li>
          <li data-at="75"><span class="pg-step-dot"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Budowa</li>
          <li data-at="100"><span class="pg-step-dot"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Start</li>
        </ol>
        <p class="pg-hint">Kliknij fiszki wokół błyskawicy, żeby poznać funkcje core. Gdy błyskawica się wyładuje, w jej miejscu pojawi się formularz zapisu.</p>
        <div class="pg-actions">
          <button type="button" class="pg-btn" data-pg-open>Zapisz się teraz <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></button>
          <button type="button" class="pg-ghost pg-ghost--outline" data-pg-replay><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7"/><path d="M3 4v5h5"/></svg>Od początku</button>
        </div>
      </div>
    </section>

    <section class="pg-stage" aria-label="Animacja ładowania i funkcje core" data-pg-stage data-progress="73" data-form-seconds="15" data-loop="true" data-initial="{{ session('prelaunch_subscribed') ? 'sent' : ($errors->any() ? 'form' : '') }}">
      <div class="pg-bolt-box" data-pg-boltbox>
        <div class="pg-glow" aria-hidden="true" data-pg-glow></div>
        <div class="pg-ground-shadow" aria-hidden="true"></div>
        <div class="pg-float">
          <div class="pg-spin" data-pg-spin>
            <svg class="pg-face pg-face--front" data-pg-front viewBox="0 0 220 340" role="img" aria-label="Błyskawica ładowania premiery">
              <defs>
                <clipPath id="pgBoltClip"><path d="M120 12 L36 196 L100 196 L76 328 L186 132 L122 132 L170 12 Z"/></clipPath>
                <linearGradient id="pgLiquid" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#99f6e4"/><stop offset=".35" stop-color="#2dd4bf"/><stop offset="1" stop-color="#115e59"/></linearGradient>
                <linearGradient id="pgGlass" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#FFFFFF" stop-opacity=".45"/><stop offset=".5" stop-color="#FFFFFF" stop-opacity=".1"/><stop offset="1" stop-color="#DDE7E2" stop-opacity=".3"/></linearGradient>
              </defs>
              <path d="M120 12 L36 196 L100 196 L76 328 L186 132 L122 132 L170 12 Z" fill="url(#pgGlass)" stroke="#FFFFFF" stroke-opacity=".9" stroke-width="16" stroke-linejoin="round"/>
              <g clip-path="url(#pgBoltClip)">
                <g data-pg-level transform="translate(0 340)">
                  <g class="pg-wave-back"><path d="M-220 4 Q-165 -8 -110 4 T0 4 T110 4 T220 4 T330 4 T440 4 V420 H-220 Z" fill="#2dd4bf" opacity=".45"/></g>
                  <g class="pg-wave"><path d="M-220 0 Q-165 12 -110 0 T0 0 T110 0 T220 0 T330 0 T440 0 V420 H-220 Z" fill="url(#pgLiquid)"/></g>
                  <circle class="pg-bubble" cx="96" cy="120" r="3" fill="#FFFFFF" opacity=".8"/>
                  <circle class="pg-bubble pg-b2" cx="128" cy="140" r="2" fill="#FFFFFF" opacity=".8"/>
                  <circle class="pg-bubble pg-b3" cx="110" cy="160" r="2.5" fill="#FFFFFF" opacity=".8"/>
                  <circle class="pg-bubble pg-b4" cx="140" cy="110" r="1.6" fill="#FFFFFF" opacity=".8"/>
                </g>
              </g>
              <path d="M120 12 L36 196 L100 196 L76 328 L186 132 L122 132 L170 12 Z" fill="none" stroke="#0E1513" stroke-opacity=".14" stroke-width="2" stroke-linejoin="round"/>
              <path d="M118 30 L58 166" stroke="#FFFFFF" stroke-opacity=".85" stroke-width="5" stroke-linecap="round" fill="none"/>
              <path d="M160 26 L132 92" stroke="#FFFFFF" stroke-opacity=".55" stroke-width="3" stroke-linecap="round" fill="none"/>
              <g data-pg-cracks clip-path="url(#pgBoltClip)" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-dasharray="260" stroke-dashoffset="260" opacity="0">
<path d="M112 165 L118 140 L112 122 L124 96 L120 72 L134 44 L142 18" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M112 165 L96 150 L88 132 L72 121 L62 104" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M112 165 L90 172 L76 167 L58 184 L42 191" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M112 165 L134 156 L150 160 L168 146 L186 136" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M112 165 L118 186 L106 210 L112 236 L98 262 L94 296 L80 324" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M112 165 L132 184 L138 206 L152 198" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M118 140 L132 128 L142 131" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M106 210 L92 214 L86 206" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M98 262 L110 271" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M72 121 L76 100 L84 90" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M124 96 L140 88" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M100 158 L106 152 L116 151 L124 156" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M126 172 L120 180 L108 181 L100 175" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M84 150 L99 137 L121 135 L140 147" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M141 181 L128 197 L104 199 L87 187" stroke="#0E1513" stroke-opacity=".28" stroke-width="1.8"/>
<path d="M112 165 L118 140 L112 122 L124 96 L120 72 L134 44 L142 18" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M112 165 L96 150 L88 132 L72 121 L62 104" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M112 165 L90 172 L76 167 L58 184 L42 191" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M112 165 L134 156 L150 160 L168 146 L186 136" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M112 165 L118 186 L106 210 L112 236 L98 262 L94 296 L80 324" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M112 165 L132 184 L138 206 L152 198" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M118 140 L132 128 L142 131" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M106 210 L92 214 L86 206" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M98 262 L110 271" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M72 121 L76 100 L84 90" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M124 96 L140 88" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M100 158 L106 152 L116 151 L124 156" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M126 172 L120 180 L108 181 L100 175" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M84 150 L99 137 L121 135 L140 147" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
<path d="M141 181 L128 197 L104 199 L87 187" stroke="#FFFFFF" stroke-opacity=".95" stroke-width=".8"/>
                <circle cx="112" cy="165" r="4" fill="#FFFFFF" fill-opacity=".9" stroke="none"/>
              </g>
            </svg>
          </div>
        </div>
        <div class="pg-splash" aria-hidden="true" data-pg-splash><div class="pg-ring" data-pg-ring></div></div>
        <div class="pg-chips">
          <button type="button" class="pg-chip" style="top: 0%; right: 92%" aria-expanded="false" aria-controls="pg-chip-0">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Strefy systemowe</span>
            <span class="pg-chip-desc" id="pg-chip-0">Odrębne logowanie, dedykowane sesje i zaawansowane zarządzanie uprawnieniami.</span>
          </button>
          <button type="button" class="pg-chip pg-chip--r" style="top: 7%; left: 92%" aria-expanded="false" aria-controls="pg-chip-1">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Logowanie e-mail + PIN</span>
            <span class="pg-chip-desc" id="pg-chip-1">Bezpieczne uwierzytelnianie: nowoczesne logowanie przy użyciu kodu z e-maila oraz kodu PIN.</span>
          </button>
          <button type="button" class="pg-chip" style="top: 19%; right: 96%" aria-expanded="false" aria-controls="pg-chip-2">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Słowniki globalne</span>
            <span class="pg-chip-desc" id="pg-chip-2">Wbudowane bazy krajów, języków, walut oraz aktualnych stawek VAT.</span>
          </button>
          <button type="button" class="pg-chip pg-chip--r" style="top: 29%; left: 96%" aria-expanded="false" aria-controls="pg-chip-3">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Audit Trail</span>
            <span class="pg-chip-desc" id="pg-chip-3">Pełny audyt zmian: automatyczna historia we wszystkich źródłach danych — kto, co i kiedy zmienił.</span>
          </button>
          <button type="button" class="pg-chip" style="top: 41%; right: 98%" aria-expanded="false" aria-controls="pg-chip-4">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Lokalizacja i18n</span>
            <span class="pg-chip-desc" id="pg-chip-4">Precyzyjne formatowanie tekstów, liczb i dat dostosowane do języka użytkownika.</span>
          </button>
          <button type="button" class="pg-chip pg-chip--r" style="top: 51%; left: 96%" aria-expanded="false" aria-controls="pg-chip-5">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Standardy i dokumentacja</span>
            <span class="pg-chip-desc" id="pg-chip-5">Spójne standardy kodu sprawdzane automatycznie, aktualna dokumentacja i kontrolowane wydania każdego pakietu.</span>
          </button>
          <button type="button" class="pg-chip" style="bottom: 26%; right: 94%" aria-expanded="false" aria-controls="pg-chip-6">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Cookies Consent 2.0</span>
            <span class="pg-chip-desc" id="pg-chip-6">Zarządzanie zgodami na pliki cookies zgodne ze standardem Consent 2.0 — gotowe do podpięcia narzędzi analitycznych.</span>
          </button>
          <button type="button" class="pg-chip pg-chip--r" style="bottom: 15%; left: 90%" aria-expanded="false" aria-controls="pg-chip-7">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Dostępność WCAG 2.2</span>
            <span class="pg-chip-desc" id="pg-chip-7">Interfejsy zgodne z WCAG 2.2: odpowiedni kontrast, obsługa z klawiatury i czytników ekranu.</span>
          </button>
          <button type="button" class="pg-chip" style="bottom: 2%; right: 84%" aria-expanded="false" aria-controls="pg-chip-8">
            <span class="pg-chip-head"><span class="pg-chip-check"><svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>Motywy per strefa</span>
            <span class="pg-chip-desc" id="pg-chip-8">Niezależny system motywów dla każdej strefy i gotowe widoki oparte na Polygon Design System.</span>
          </button>
        </div>
      </div>

      <div class="pg-formwrap" id="zapis" data-pg-formwrap hidden>
        <div class="pg-sheet" data-pg-sheet>
          <form class="pg-form" data-pg-form method="post" action="{{ route('prelaunch.store') }}" novalidate>
            @csrf
            <div class="pg-sheet-head">
              <div class="pg-sheet-title">
                <span class="pg-tile"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg></span>
                <div class="pg-sheet-text"><h2>Zapisz się na start</h2><p>Powiadomienie o premierze Polygon</p></div>
                <button type="button" class="pg-close" data-pg-close aria-label="Zamknij formularz i wróć do animacji"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></button>
              </div>
              <div class="pg-timer" aria-hidden="true">
                <span data-pg-timer-label>Formularz zapisu</span>
                <div class="pg-timer-track"><div class="pg-timer-fill" data-pg-timer-fill></div></div>
              </div>
            </div>
            <div class="pg-sheet-body">
              <div class="pg-field-group">
                <label class="pg-field-label" for="pg-email">E-mail</label>
                <div class="pg-field @error('email') is-invalid @enderror" data-pg-field="email">
                  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/></svg>
                  <input id="pg-email" type="email" name="email" required maxlength="255" placeholder="twoj@email.pl" autocomplete="email" value="{{ old('email') }}">
                </div>
              @error('email')<p class="pg-error" id="pg-email-error" data-pg-error="email">{{ $message }}</p>@enderror
              </div>
              <fieldset class="pg-field-group pg-fieldset">
                <legend class="pg-field-label">Jakiej aplikacji brakuje Ci w codziennej pracy? (zaznacz dowolne)</legend>
                <div class="pg-apps">
              <label class="pg-app">
                <input type="checkbox" name="apps[]" value="simplyQ" @checked(in_array('simplyQ', old('apps', []), true))>
                <span class="pg-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3z"/><path d="M9 12l2 2 4-4"/></svg></span>
                <span class="pg-app-text"><span class="pg-app-name">SimplyQ</span><span class="pg-app-desc">Monitoring jakości w zespole</span></span>
              </label>
              <label class="pg-app">
                <input type="checkbox" name="apps[]" value="smartBoard" @checked(in_array('smartBoard', old('apps', []), true))>
                <span class="pg-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7.5" cy="15.5" r="3.5"/><path d="M10 13l9-9"/><path d="M16 7l2 2"/><path d="M13.5 9.5l2 2"/></svg></span>
                <span class="pg-app-text"><span class="pg-app-name">SmartBoard</span><span class="pg-app-desc">System zarządzania licencjami</span></span>
              </label>
              <label class="pg-app">
                <input type="checkbox" name="apps[]" value="simplyTry" @checked(in_array('simplyTry', old('apps', []), true))>
                <span class="pg-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 9l3 3-3 3"/><path d="M13 15h4"/></svg></span>
                <span class="pg-app-text"><span class="pg-app-name">SimplyTry</span><span class="pg-app-desc">Zarządzanie środowiskiem deweloperskim</span></span>
              </label>
              <label class="pg-app">
                <input type="checkbox" name="apps[]" value="elearning" @checked(in_array('elearning', old('apps', []), true))>
                <span class="pg-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 9l10-5 10 5-10 5-10-5z"/><path d="M6 11v5c0 1.5 3 3 6 3s6-1.5 6-3v-5"/></svg></span>
                <span class="pg-app-text"><span class="pg-app-name">E-learning</span><span class="pg-app-desc">Platforma szkoleń i kursów</span></span>
              </label>
              <label class="pg-app">
                <input type="checkbox" name="apps[]" value="service" @checked(in_array('service', old('apps', []), true))>
                <span class="pg-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18l3 3 6.3-6.3a4 4 0 0 0 5.4-5.4l-2.5 2.5-2.5-.5-.5-2.5 2.5-2.5z"/></svg></span>
                <span class="pg-app-text"><span class="pg-app-name">Serwis urządzeń</span><span class="pg-app-desc">System zarządzania serwisem</span></span>
              </label>
              <label class="pg-app">
                <input type="checkbox" name="apps[]" value="planner" @checked(in_array('planner', old('apps', []), true))>
                <span class="pg-ico"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18"/><path d="M8 3v4"/><path d="M16 3v4"/><path d="M8 14h2"/><path d="M14 14h2"/><path d="M8 18h2"/></svg></span>
                <span class="pg-app-text"><span class="pg-app-name">Planer produkcyjny</span><span class="pg-app-desc">Planowanie i harmonogram produkcji</span></span>
              </label>
                </div>
            @error('apps.*')<p class="pg-error" data-pg-error="apps">{{ $message }}</p>@enderror
              </fieldset>
              <p class="pg-small">Jedna wiadomość w dniu startu. Bez spamu.</p>
              <p class="pg-error" data-pg-form-error hidden></p>
            </div>
            <div class="pg-sheet-foot">
              <button type="button" class="pg-cancel" data-pg-close><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>Anuluj</button>
              <button type="submit" class="pg-save"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10 21a2 2 0 0 0 4 0"/></svg>Powiadom mnie</button>
            </div>
          </form>
        </div>

        <div class="pg-sheet" role="status" data-pg-success hidden>
          <div class="pg-sheet-head">
            <div class="pg-sheet-title">
              <span class="pg-tile pg-tile--ok"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12l5 5L20 7"/></svg></span>
              <div class="pg-sheet-text"><h2>Jesteś na liście!</h2><p>Damy znać, gdy Polygon wystartuje.</p></div>
            </div>
          </div>
          <div class="pg-success-body">Dzięki za wskazanie, czego Ci brakuje — Twoje odpowiedzi pomogą nam ustalić kolejność modułów.</div>
        </div>
      </div>
    </section>
  </main>

  <footer class="pg-wrap pg-footer">
    <span>© 2026 Polygon</span>
    <span class="pg-footer-brand">Projekt i realizacja <a href="https://simplysmart13.local/" aria-label="Simplysmart — strona główna"><img src="{{ asset('prelaunch/') }}/img/simplysmart.svg" alt="Simplysmart" width="100" height="20"></a></span>
  </footer>
</div>
<script src="{{ asset('prelaunch/') }}/js/prelaunch.js" defer></script>
</body>
</html>
