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

return [

    'badge' => 'Prelaunch',
    'eyebrow' => 'Start: grudzień 2026',
    'title_before' => 'Buduję Twoją',
    'title_accent' => 'przestrzeń',
    'lead_strong' => 'Jeden core, wiele możliwości.',
    'lead' => 'Łącz moduły w spójną całość i buduj narzędzia dopasowane do własnych potrzeb, bez zbędnych funkcji i kompromisów.',

    'stage_aria' => 'Animacja ładowania i funkcje core',
    'hint' => 'Kliknij fiszki wokół błyskawicy, żeby poznać funkcje core. Gdy błyskawica się wyładuje, w jej miejscu pojawi się formularz zapisu.',

    'sign_up_now' => 'Zapisz się teraz',

    'steps' => [
        'concept' => 'Koncepcja',
        'design' => 'Projekt',
        'build' => 'Budowa',
        'start' => 'Start',
    ],

    'wait' => [
        'form' => 'Formularz zapisu',
        'paused' => 'Wstrzymano — wypełniasz formularz',
        'countdown' => 'Błyskawica naładuje się ponownie za :seconds s',
    ],

    'form' => [
        'title' => 'Zapisz się na start',
        'subtitle' => 'Powiadomienie o premierze Polygon',
        'close' => 'Zamknij formularz i wróć do animacji',
        'email' => 'E-mail',
        'email_placeholder' => 'twoj@email.pl',
        'apps_legend' => 'Jakiej aplikacji brakuje Ci w codziennej pracy? (zaznacz dowolne)',
        'privacy_note' => 'Jedna wiadomość w dniu startu. Bez spamu. Zasady przetwarzania danych:',
        'privacy_link' => 'polityka prywatności',
        'submit' => 'Powiadom mnie',
    ],

    'sent' => [
        'title' => 'Jesteś na liście!',
        'subtitle' => 'Damy znać, gdy Polygon wystartuje.',
        'body' => 'Dzięki za wskazanie, czego Ci brakuje — Twoje odpowiedzi pomogą nam ustalić kolejność modułów.',
    ],

    'error' => 'Nie udało się zapisać. Spróbuj ponownie za chwilę.',

    'apps' => [
        'simplyQ' => ['name' => 'SimplyQ', 'description' => 'Monitoring jakości w zespole'],
        'smartBoard' => ['name' => 'SmartBoard', 'description' => 'System zarządzania licencjami'],
        'simplyTry' => ['name' => 'SimplyTry', 'description' => 'Zarządzanie środowiskiem deweloperskim'],
        'elearning' => ['name' => 'E-learning', 'description' => 'Platforma szkoleń i kursów'],
        'service' => ['name' => 'Serwis urządzeń', 'description' => 'System zarządzania serwisem'],
        'planner' => ['name' => 'Planer produkcyjny', 'description' => 'Planowanie i harmonogram produkcji'],
    ],

    'features' => [
        'zones' => ['title' => 'Strefy systemowe', 'description' => 'Odrębne logowanie, dedykowane sesje i zaawansowane zarządzanie uprawnieniami.'],
        'sign_in' => ['title' => 'Logowanie e-mail + PIN', 'description' => 'Bezpieczne uwierzytelnianie: nowoczesne logowanie przy użyciu kodu z e-maila oraz kodu PIN.'],
        'dictionaries' => ['title' => 'Słowniki globalne', 'description' => 'Wbudowane bazy krajów, języków, walut oraz aktualnych stawek VAT.'],
        'audit' => ['title' => 'Audit Trail', 'description' => 'Pełny audyt zmian: automatyczna historia we wszystkich źródłach danych — kto, co i kiedy zmienił.'],
        'locale' => ['title' => 'Lokalizacja i18n', 'description' => 'Precyzyjne formatowanie tekstów, liczb i dat dostosowane do języka użytkownika.'],
        'standards' => ['title' => 'Standardy i dokumentacja', 'description' => 'Spójne standardy kodu sprawdzane automatycznie, aktualna dokumentacja i kontrolowane wydania każdego pakietu.'],
        'cookies' => ['title' => 'Cookies Consent 2.0', 'description' => 'Zarządzanie zgodami na pliki cookies zgodne ze standardem Consent 2.0 — gotowe do podpięcia narzędzi analitycznych.'],
        'wcag' => ['title' => 'Dostępność WCAG 2.2', 'description' => 'Interfejsy zgodne z WCAG 2.2: odpowiedni kontrast, obsługa z klawiatury i czytników ekranu.'],
        'themes' => ['title' => 'Motywy per strefa', 'description' => 'Niezależny system motywów dla każdej strefy i gotowe widoki oparte na Polygon Design System.'],
    ],

    'footer' => [
        'copyright' => '© 2026 Polygon',
        'built_by' => 'Projekt i realizacja',
        'home_aria' => 'Polygon — strona główna',
        'simplysmart_aria' => 'Simplysmart — strona główna',
    ],

    'theme' => [
        'legend' => 'Tryb kolorów',
    ],

    'accessibility' => [
        'title' => 'Dostępność',
        'subtitle' => 'Rozmiar tekstu i kontrast zgodne z WCAG 2.2',
        'close' => 'Zamknij ustawienia dostępności',
        'strip' => 'Zmiany działają od razu i zostają zapamiętane w tej przeglądarce',
        'font_size' => 'Rozmiar tekstu',
        'contrast' => 'Kontrast',
        'contrast_standard' => 'Standardowy',
        'contrast_standard_description' => 'Kolory trybu jasnego albo ciemnego z przełącznika obok',
        'contrast_wcag_description' => 'Tekst w kontraście co najmniej 4,5:1 (AA), bez cieni',
        'contrast_wcag_contrast_description' => 'Kontrast co najmniej 7:1 (AAA), jasny tekst na czarnym tle',
        'reset' => 'Przywróć domyślne',
        'done' => 'Gotowe',
    ],

    'consent' => [
        'aria' => 'Zgoda na pliki cookies',
        'text' => 'Używamy plików cookies niezbędnych do działania strony. Za Twoją zgodą dodamy też cookies analityczne i marketingowe. Szczegóły znajdziesz w',
        'policy_link' => 'polityce cookies',
        'accept' => 'Zgadzam się',
        'reject' => 'Tylko niezbędne',
        'settings' => 'Ustawienia',
        'open_settings' => 'Ustawienia cookies',
        'dialog_title' => 'Ustawienia cookies',
        'dialog_subtitle' => 'Na co zgadzasz się na tej stronie',
        'dialog_strip' => 'Niezbędne działają zawsze, pozostałe tylko za Twoją zgodą',
        'dialog_intro' => 'Wybierz, na które pliki cookies się zgadzasz. Zgodę możesz zmienić albo wycofać w każdej chwili przyciskiem „Ustawienia cookies” w stopce strony.',
        'always_on' => 'Zawsze włączone',
        'browser_note' => 'Pliki cookies możesz też zablokować albo usunąć w ustawieniach przeglądarki — instrukcje dla popularnych przeglądarek są w',
        'browser_link' => 'polityce cookies',
        'save' => 'Zapisz wybór',
        'accept_all' => 'Zaakceptuj wszystkie',
        'reject_all' => 'Odrzuć wszystkie',
        'close' => 'Zamknij ustawienia cookies',
        'saved' => 'Zapisano ustawienia cookies.',
        'categories' => [
            'necessary' => ['label' => 'Niezbędne', 'description' => 'Sesja, ochrona formularzy przed nadużyciami, zapamiętanie Twojego wyboru zgód i ustawień wyglądu. Bez nich strona nie działa, dlatego nie wymagają zgody.'],
            'analytics' => ['label' => 'Analityczne', 'description' => 'Anonimowe statystyki odwiedzin, które pokazują, co na stronie działa, a co warto poprawić.'],
            'marketing' => ['label' => 'Marketingowe', 'description' => 'Pomiar skuteczności kampanii i dopasowanie reklam do Twoich zainteresowań, także na innych stronach.'],
        ],
    ],

    'cookies' => [
        'zone' => 'strefa',
        'name' => 'Nazwa',
        'purpose_heading' => 'Cel',
        'lifetime_heading' => 'Ważność',
        'purpose' => [
            'session' => 'Sesja strony — utrzymuje stan między kolejnymi wejściami (np. komunikat po zapisie).',
            'xsrf' => 'Ochrona formularzy przed atakiem CSRF (podszyciem się pod Twoje żądanie).',
            'zone_session' => 'Sesja zalogowanego konta w strefie aplikacji.',
            'trusted_device' => 'Zaufane urządzenie — pozwala pominąć kod z e-maila przy kolejnym logowaniu, jeśli o to poprosisz.',
            'consent' => 'Twój wybór zgód na pliki cookies.',
            'theme' => 'Wybrany tryb kolorów (jasny, ciemny, wysoki kontrast).',
            'font_size' => 'Wybrany rozmiar tekstu.',
        ],
        'lifetime' => [
            'session' => 'do 2 godzin bezczynności',
            'xsrf' => 'do 2 godzin bezczynności',
            'zone_session' => 'do końca sesji strefy',
            'trusted_device' => 'do końca zaufania urządzenia',
            'consent' => '180 dni',
            'theme' => '1 rok',
            'font_size' => '1 rok',
        ],
    ],

    'legal' => [
        'footer_aria' => 'Informacje prawne',
        'updated' => 'Ostatnia aktualizacja: :date',
        'back' => 'Strona główna',
        'external' => '(otwiera się w nowej karcie)',

        'privacy' => [
            'title' => 'Polityka prywatności',
            'lead' => 'Jak przetwarzamy dane osobowe osób odwiedzających stronę startową Polygon i zapisujących się na powiadomienie o premierze.',
            'controller' => [
                'heading' => 'Administrator danych',
                'p1' => 'Administratorem Twoich danych osobowych jest :controller.',
                'p2' => 'W sprawach danych osobowych napisz na adres :email.',
            ],
            'data' => [
                'heading' => 'Jakie dane przetwarzamy',
                'p1' => 'Przetwarzamy tylko dane, które są potrzebne:',
                'items' => [
                    '1' => 'adres e-mail podany w formularzu zapisu na premierę,',
                    '2' => 'aplikacje zaznaczone w formularzu jako potrzebne w Twojej pracy,',
                    '3' => 'dane techniczne: adres IP, typ przeglądarki i czas wejścia, zapisywane w dziennikach serwera i w plikach cookies niezbędnych do działania strony.',
                ],
            ],
            'purposes' => [
                'heading' => 'Cele i podstawy przetwarzania',
                'p1' => 'Dane przetwarzamy w następujących celach:',
                'items' => [
                    '1' => 'wysłanie powiadomienia o premierze Polygon — na podstawie Twojej zgody (art. 6 ust. 1 lit. a RODO), wyrażonej zapisem w formularzu,',
                    '2' => 'ustalenie kolejności budowy modułów na podstawie zaznaczonych aplikacji — w ramach naszego prawnie uzasadnionego interesu (art. 6 ust. 1 lit. f RODO),',
                    '3' => 'zapewnienie bezpieczeństwa strony i ochrona przed nadużyciami, np. ograniczenie liczby zapisów z jednego adresu IP — w ramach naszego prawnie uzasadnionego interesu (art. 6 ust. 1 lit. f RODO).',
                ],
            ],
            'retention' => [
                'heading' => 'Jak długo przechowujemy dane',
                'p1' => 'Adres e-mail i wybrane aplikacje przechowujemy do wysłania powiadomienia o premierze albo do wycofania zgody — w zależności od tego, co nastąpi wcześniej.',
                'p2' => 'Dane techniczne w dziennikach serwera przechowujemy nie dłużej niż 30 dni, chyba że są potrzebne do wyjaśnienia nadużycia.',
            ],
            'recipients' => [
                'heading' => 'Komu przekazujemy dane',
                'p1' => 'Dane mogą trafić wyłącznie do podmiotów, które świadczą dla nas usługi: hostingu serwera i poczty elektronicznej. Przetwarzają je na nasze polecenie, na podstawie umowy powierzenia.',
                'p2' => 'Nie sprzedajemy danych i nie udostępniamy ich w celach marketingowych innym podmiotom. Jeśli dostawca usług przetwarza dane poza Europejskim Obszarem Gospodarczym, odbywa się to na podstawie standardowych klauzul umownych zatwierdzonych przez Komisję Europejską.',
            ],
            'rights' => [
                'heading' => 'Twoje prawa',
                'p1' => 'W związku z przetwarzaniem danych masz prawo do:',
                'items' => [
                    '1' => 'dostępu do swoich danych i otrzymania ich kopii,',
                    '2' => 'sprostowania nieprawidłowych danych,',
                    '3' => 'usunięcia danych i ograniczenia ich przetwarzania,',
                    '4' => 'przeniesienia danych do innego administratora,',
                    '5' => 'sprzeciwu wobec przetwarzania opartego na prawnie uzasadnionym interesie,',
                    '6' => 'wycofania zgody w dowolnym momencie — bez wpływu na zgodność z prawem przetwarzania przed jej wycofaniem.',
                ],
                'p2' => 'Masz też prawo wnieść skargę do Prezesa Urzędu Ochrony Danych Osobowych (ul. Stawki 2, 00-193 Warszawa), jeśli uważasz, że przetwarzamy Twoje dane niezgodnie z prawem.',
            ],
            'voluntary' => [
                'heading' => 'Dobrowolność i profilowanie',
                'p1' => 'Podanie adresu e-mail jest dobrowolne, ale bez niego nie wyślemy powiadomienia o premierze. Zaznaczenie aplikacji jest w pełni opcjonalne.',
                'p2' => 'Nie podejmujemy wobec Ciebie decyzji w sposób zautomatyzowany i nie profilujemy Cię na podstawie podanych danych.',
            ],
            'cookies' => [
                'heading' => 'Pliki cookies',
                'p1' => 'Zasady korzystania z plików cookies i sposób zarządzania zgodami opisuje polityka cookies.',
            ],
            'changes' => [
                'heading' => 'Zmiany polityki',
                'p1' => 'Politykę możemy zmienić, np. po dodaniu nowej funkcji strony albo zmianie przepisów. Aktualna wersja jest zawsze dostępna na tej stronie, z datą ostatniej aktualizacji.',
            ],
        ],

        'cookies' => [
            'title' => 'Polityka cookies',
            'lead' => 'Jakich plików cookies używa strona startowa Polygon, po co i jak możesz nimi zarządzać.',
            'what' => [
                'heading' => 'Czym są pliki cookies',
                'p1' => 'Pliki cookies (ciasteczka) to małe pliki tekstowe, które strona zapisuje w Twojej przeglądarce. Przy kolejnych wejściach przeglądarka odsyła je stronie, dzięki czemu strona pamięta np. Twoją sesję albo wybrane ustawienia.',
                'p2' => 'Administratorem danych zbieranych za pomocą plików cookies jest :controller. Więcej o przetwarzaniu danych przeczytasz w polityce prywatności.',
            ],
            'categories' => [
                'heading' => 'Rodzaje plików cookies',
                'p1' => 'Pliki cookies dzielimy na trzy kategorie. Niezbędne działają zawsze, pozostałe — tylko za Twoją zgodą.',
            ],
            'list' => [
                'heading' => 'Pliki cookies niezbędne',
                'p1' => 'Strona ustawia obecnie wyłącznie poniższe pliki cookies niezbędne. Narzędzia analityczne i marketingowe uruchamiamy dopiero po Twojej zgodzie — gdy je dodamy, opiszemy tutaj ich pliki cookies.',
            ],
            'manage' => [
                'heading' => 'Zarządzanie zgodą',
                'p1' => 'Przy pierwszej wizycie pasek zgody pozwala zaakceptować wszystkie pliki cookies, ograniczyć je do niezbędnych albo wybrać kategorie w ustawieniach. Twój wybór zapamiętujemy na 180 dni.',
                'p2' => 'Zgodę możesz zmienić albo wycofać w każdej chwili — przyciskiem poniżej albo „Ustawienia cookies” w stopce każdej strony. Stan zgody przekazujemy narzędziom zgodnie ze standardem Google Consent Mode v2.',
            ],
            'browser' => [
                'heading' => 'Ustawienia przeglądarki',
                'p1' => 'Niezależnie od zgody na stronie możesz zarządzać plikami cookies w ustawieniach przeglądarki: zablokować je wszystkie albo tylko pliki cookies stron trzecich, usunąć zapisane lub włączyć powiadamianie o każdym nowym pliku.',
                'p2' => 'Zablokowanie plików cookies niezbędnych może utrudnić korzystanie ze strony, np. wysłanie formularza zapisu. Instrukcje producentów popularnych przeglądarek:',
            ],
            'changes' => [
                'heading' => 'Zmiany polityki',
                'p1' => 'Politykę cookies aktualizujemy przy każdej zmianie używanych plików cookies. Jeśli zmiana obejmuje kategorie wymagające zgody, pasek zgody pojawi się ponownie.',
            ],
        ],
    ],

];
