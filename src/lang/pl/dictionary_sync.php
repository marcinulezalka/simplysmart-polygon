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
| Wspólny silnik synchronizacji słowników (DictionarySync): podsumowanie przebiegu, komunikaty i status.
*/

return [
    'summary' => 'Dodano: :added, zmieniono: :updated, wycofano: :deactivated (wierszy źródła: :total).',
    'interrupted' => 'Przebieg przerwany — przekroczony czas.',
    'not_syncable' => 'Słownik :dictionary nie jest synchronizowany wspólnym silnikiem.',
    'busy' => 'Synchronizacja tego słownika już trwa.',
    'busy_request' => 'Trwa inna synchronizacja tego słownika — wyślij prośbę ponownie później.',
    'started' => 'Synchronizacja dodana do kolejki.',
    'account_deleted' => 'konto usunięte',
    'status' => [
        'title' => 'Ostatnia synchronizacja',
        'never' => 'Słownik nie był jeszcze synchronizowany.',
        'state' => 'Stan',
        'initiator' => 'Uruchomił(a)',
        'started_at' => 'Rozpoczęto',
        'finished_at' => 'Zakończono',
        'duration' => 'Czas trwania',
        'duration_value' => ':seconds s',
        'result' => 'Wynik',
        'sync_now' => 'Synchronizuj teraz',
    ],
];
