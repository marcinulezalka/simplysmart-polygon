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

    'dictionary_update_status' => [
        'pending' => 'Czeka na administratora',
        'approved' => 'Zatwierdzona, w kolejce',
        'done' => 'Wykonana',
        'failed' => 'Nieudana',
        'rejected' => 'Odrzucona',
    ],

    'dictionary_sync_status' => [
        'running' => 'Trwa',
        'completed' => 'Zakończona',
        'failed' => 'Nieudana',
    ],

    'dictionary_sync_trigger' => [
        'zone' => 'Konto strefy',
        'admin' => 'Administrator',
        'schedule' => 'Harmonogram',
        'request' => 'Zatwierdzona prośba',
    ],

    'tax_rate_exempt_short' => 'zw',
    'record_status' => [
        'draft' => 'Szkic',
        'pending' => 'Oczekuje',
        'active' => 'Aktywny',
        'blocked' => 'Zablokowany',
        'migrating' => 'Migracja',
        'quarantined' => 'Kwarantanna',
        'archived' => 'Zarchiwizowany',
    ],
    'tax_rate_type' => [
        'standard' => 'Podstawowa',
        'reduced' => 'Obniżona',
        'super-reduced' => 'Super obniżona',
        'zero' => 'Zerowa',
        'exempt' => 'Zwolniona (zw)',
    ],
    'measure_unit_kind' => [
        'count' => 'Sztuki',
        'mass' => 'Masa',
        'length' => 'Długość',
        'area' => 'Powierzchnia',
        'volume' => 'Objętość',
        'time' => 'Czas',
        'energy' => 'Energia',
        'service' => 'Usługa',
        'packaging' => 'Opakowanie',
    ],
    'resource_kind' => [
        'room' => 'Gabinet',
        'equipment' => 'Sprzęt',
        'other' => 'Inny zasób',
    ],
    'color_theme' => [
        'auto' => 'Automatyczny',
        'light' => 'Jasny',
        'dark' => 'Ciemny',
        'wcag' => 'WCAG',
        'wcag-contrast' => 'WCAG duży kontrast',
        'monochrome' => 'Monochrome',
        'moderngrad' => 'ModernGrad',
        'cloud-neon' => 'Cloud Neon',
        'blue-acid' => 'Blue Acid',
        'acid-lime' => 'Acid Lime',
        'night-purple' => 'Night Purple',
        'sapphire-tension' => 'Sapphire Tension',
        'ocean-steward' => 'Ocean Steward',
    ],
    'font_size' => [
        'a' => 'Standardowa',
        'aa' => 'Powiększona',
        'aaa' => 'Znacznie powiększona',
    ],
    'booking_status' => [
        'booked' => 'zapisana',
        'confirmed' => 'potwierdzona',
        'completed' => 'wykonana',
        'cancelled' => 'odwołana',
        'no_show' => 'nieobecność',
    ],
    'lease_mode' => [
        'windows' => 'okna na wyłączność',
        'on_demand' => 'na żądanie (wolne terminy)',
    ],
    'lease_access' => [
        'book' => 'zapis wizyt',
        'view' => 'podgląd grafiku',
        'wallboard' => 'tablica publiczna',
    ],
    'contract_status' => [
        'upcoming' => 'przyszła',
        'active' => 'obowiązuje',
        'expired' => 'wygasła',
    ],
    'continent' => [
        'europe' => 'Europa',
        'asia' => 'Azja',
        'north-america' => 'Ameryka Północna',
        'south-america' => 'Ameryka Południowa',
        'africa' => 'Afryka',
        'oceania' => 'Oceania',
        'antarctica' => 'Antarktyda',
    ],
    'task_status' => [
        'open' => 'Otwarte',
        'in_progress' => 'W toku',
        'check' => 'Do sprawdzenia',
        'done' => 'Wykonane',
        'stopped' => 'Zatrzymane',
        'terminated' => 'Przerwane',
        'deleted' => 'Usunięte',
        'wont_fix' => 'Zakończone bez wykonania',
    ],
    'task_kind' => [
        'plain' => 'Zgłoszenie',
        'fix' => 'Poprawka',
        'bug' => 'Błąd',
    ],
    'peripheral_kind' => [
        'camera' => 'Kamera',
        'scanner' => 'Skaner',
        'printer' => 'Drukarka',
    ],
    'consent_decision' => [
        'accepted' => 'Akceptacja wszystkich',
        'rejected' => 'Tylko niezbędne',
        'customized' => 'Własny wybór',
    ],
    'exchange_rate_source' => [
        'nbp' => 'NBP (tabela A)',
        'manual' => 'ręczny',
    ],
    'holiday_source' => [
        'nager' => 'kalendarz świąt',
        'manual' => 'ręczny',
    ],
    'invoicing_provider' => [
        'fakturownia' => 'Fakturownia',
    ],
    'invoice_kind' => [
        'correction' => 'faktura korygująca',
        'vat' => 'faktura VAT',
        'proforma' => 'pro forma',
    ],
    'invoice_status' => [
        'draft' => 'robocza',
        'queued' => 'w kolejce do wysyłki',
        'sent' => 'wysłana',
        'failed' => 'błąd wysyłki',
    ],
    'invoice_source' => [
        'local' => 'wystawiona w aplikacji',
        'fakturownia' => 'z Fakturowni',
    ],
    'invoicing_sync_trigger' => [
        'automatic' => 'automatyczna',
        'manual' => 'na żądanie',
    ],
    'invoice_tax' => [
        'rate' => 'stawka VAT',
        'exempt' => 'zwolniona (zw)',
        'not_applicable' => 'nie podlega (np)',
    ],
    'payment_method' => [
        'transfer' => 'przelew',
        'cash' => 'gotówka',
        'card' => 'karta',
    ],
    'event_channel' => [
        'history' => 'Historia zmian',
        'notification' => 'Powiadomienie',
        'security' => 'Bezpieczeństwo',
        'api' => 'API',
    ],
    'floating_panel_position' => [
        'top-left' => 'Lewy górny róg',
        'top-center' => 'Środek u góry',
        'top-right' => 'Prawy górny róg',
        'middle-left' => 'Lewy środek',
        'middle-right' => 'Prawy środek',
        'bottom-left' => 'Lewy dolny róg',
        'bottom-center' => 'Środek na dole',
        'bottom-right' => 'Prawy dolny róg',
    ],
    'mail_encryption' => [
        'ssl' => 'SSL',
        'tls' => 'TLS',
        'none' => 'Brak',
    ],
    'whistleblowing_category' => [
        'corruption' => 'Korupcja',
        'public_procurement' => 'Zamówienia publiczne',
        'financial_services' => 'Usługi, produkty i rynki finansowe',
        'money_laundering' => 'Przeciwdziałanie praniu pieniędzy i finansowaniu terroryzmu',
        'product_safety' => 'Bezpieczeństwo produktów i ich zgodność z wymogami',
        'transport_safety' => 'Bezpieczeństwo transportu',
        'environment' => 'Ochrona środowiska',
        'nuclear_safety' => 'Ochrona radiologiczna i bezpieczeństwo jądrowe',
        'food_safety' => 'Bezpieczeństwo żywności i pasz',
        'animal_health' => 'Zdrowie i dobrostan zwierząt',
        'public_health' => 'Zdrowie publiczne',
        'consumer_protection' => 'Ochrona konsumentów',
        'privacy' => 'Ochrona prywatności i danych osobowych',
        'network_security' => 'Bezpieczeństwo sieci i systemów teleinformatycznych',
        'public_finances' => 'Interesy finansowe Skarbu Państwa, samorządu i Unii Europejskiej',
        'internal_market' => 'Rynek wewnętrzny Unii Europejskiej (konkurencja, pomoc publiczna, podatki)',
        'human_rights' => 'Konstytucyjne wolności i prawa człowieka i obywatela',
        'internal_rules' => 'Regulacje wewnętrzne i standardy etyczne organizacji',
        'other' => 'Inne',
    ],
    'whistleblowing_status' => [
        'received' => 'Przyjęte',
        'acknowledged' => 'Potwierdzone',
        'in_progress' => 'Działania następcze',
        'closed' => 'Zamknięte',
    ],
];
