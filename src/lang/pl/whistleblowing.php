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
    'form' => [
        'title' => 'Zgłoszenie naruszenia — :organization',
        'lead' => 'Kanał zgłoszeń wewnętrznych: zgłoś naruszenie prawa związane z działalnością organizacji. Zgłoszenie trafia wyłącznie do osób upoważnionych do jego przyjęcia, a Twoja tożsamość jest chroniona.',
        'anonymous' => 'Możesz zgłosić anonimowo — pozostaw puste pola danych. Po wysłaniu dostaniesz kod sprawy: tylko nim sprawdzisz odpowiedź i dopiszesz informacje.',
        'identity' => 'Twoje dane (dobrowolnie)',
        'privacy' => 'Dane przetwarzamy wyłącznie w celu przyjęcia zgłoszenia i działań następczych; zgłoszenie przechowujemy 3 lata po roku zakończenia działań.',
        'submit' => 'Wyślij zgłoszenie',
        'have_code' => 'Masz już kod sprawy? Sprawdź odpowiedź',
    ],
    'submitted' => [
        'title' => 'Zgłoszenie przyjęte',
        'lead' => 'Dziękujemy — zgłoszenie trafiło do osób przyjmujących zgłoszenia w :organization. Potwierdzimy jego przyjęcie w ciągu 7 dni, a informację zwrotną przekażemy najpóźniej w 3 miesiące. Twój kod sprawy:',
        'keep' => 'Zapisz kod teraz — nie pokażemy go ponownie i nie da się go odzyskać.',
    ],
    'case' => [
        'title' => 'Sprawa sygnalisty',
        'code' => 'Kod sprawy',
        'open' => 'Sprawdź',
        'unknown' => 'Nie znamy takiego kodu sprawy.',
        'summary' => 'Zgłoszenie :number z :date — stan: :status.',
        'deadlines' => 'Potwierdzenie przyjęcia do :acknowledge, informacja zwrotna do :feedback.',
        'feedback' => 'Informacja zwrotna',
        'messages' => 'Wiadomości',
        'no_messages' => 'Brak wiadomości.',
        'you' => 'Ty',
        'handler' => 'Osoba przyjmująca zgłoszenia',
        'reply' => 'Twoja wiadomość',
        'send' => 'Wyślij',
        'sent' => 'Wiadomość wysłana.',
    ],
];
