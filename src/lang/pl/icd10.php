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

/*
| Słownik ICD-10 (Icd\IcdUpdater): nazwa słownika i zakładka słowników panelu.
*/

return [
    'label' => 'Słownik ICD-10',
    'search' => 'Szukaj kodu albo nazwy',
    'count' => 'Znaleziono: :count (aktywnych w słowniku: :active)',
    'code' => 'Kod',
    'name' => 'Nazwa',
    'parent' => 'Nadrzędny',
    'active' => 'Aktywny',
    'withdrawn' => 'Wycofany',
    'empty' => 'Brak kodów — uruchom synchronizację albo zaimportuj plik.',
    'import_title' => 'Import pliku',
    'search_gov_hint' => 'Pobierz eksport ICD-10 (plik ZIP) z wyszukiwarki Centrum e-Zdrowia i wgraj go poniżej bez rozpakowywania.',
    'search_gov' => 'Otwórz wyszukiwarkę ICD-10 (CeZ)',
    'external_window' => '(otwiera się w nowym oknie)',
    'import_file' => 'Plik (ZIP albo XML z wyszukiwarki CeZ, albo własny CSV)',
    'import_hint' => 'ZIP albo XML to eksport z wyszukiwarki CeZ (wczytywany wprost, bez rozpakowywania). CSV: kolumny kod; nazwa; kod nadrzędny (opcjonalnie). Import dodaje i zmienia kody, niczego nie wycofuje.',
    'import' => 'Importuj',
    'imported' => 'Zaimportowano słownik ICD-10. :summary',
    'check_connection' => 'Sprawdź połączenie z API',
    'connection_ok' => 'Połączenie z API FHIR działa — najbliższa synchronizacja pobierze dane przez API.',
    'connection_failed' => 'Połączenie z API FHIR nie działa — najbliższa synchronizacja pobierze dane z pliku RSK3.',
    'sync_source_api' => 'Ostatnia synchronizacja: dane z API FHIR.',
    'sync_source_file' => 'Ostatnia synchronizacja: dane z pliku RSK3 (API FHIR było niedostępne).',
];
