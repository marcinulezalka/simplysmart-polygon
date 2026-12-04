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

    /*
     * Panel zarządzania strefy `polygon` (layouts/panel.blade.php, Panel\PanelNavigation).
     */
    'skip' => 'Przejdź do treści',
    'navigation' => 'Nawigacja panelu',
    'dashboard_intro' => 'Wybierz obszar, którym chcesz zarządzać.',
    'groups' => [
        'overview' => 'Przegląd',
        'management' => 'Zarządzanie',
        'settings' => 'Ustawienia',
        'help' => 'Pomoc',
    ],
    'sections' => [
        'dashboard' => ['label' => 'Pulpit', 'description' => 'Przegląd panelu zarządzania.'],
        'zones' => ['label' => 'Strefy i konta', 'description' => 'Strefy aplikacji, ich konta i dostęp do nich.'],
        'organizations' => ['label' => 'Organizacje', 'description' => 'Drzewo organizacji, jednostki, członkowie i znaki marki.'],
        'administrators' => ['label' => 'Administratorzy', 'description' => 'Konta panelu i ich role.'],
        'audit' => ['label' => 'Dziennik zdarzeń', 'description' => 'Kto, co i kiedy zmienił.'],
        'dictionaries' => ['label' => 'Słowniki', 'description' => 'Kraje, języki, waluty z kursami, święta, stawki VAT i jednostki miar.'],
        'dictionary_updates' => ['label' => 'Prośby o aktualizację', 'description' => 'Prośby stref o aktualizację słowników do zatwierdzenia.'],
        'legal_documents' => ['label' => 'Dokumenty prawne', 'description' => 'Polityka prywatności, polityka cookies i RODO w wersjach.'],
        'docs' => ['label' => 'Dokumentacja', 'description' => 'Wiki, dokumentacja techniczna i design system.'],
    ],

];
