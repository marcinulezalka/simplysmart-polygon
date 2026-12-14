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
| Shared dictionary sync engine (DictionarySync): run summary, messages and status.
*/

return [
    'summary' => 'Added: :added, updated: :updated, withdrawn: :deactivated (source rows: :total).',
    'interrupted' => 'Run interrupted — time limit exceeded.',
    'not_syncable' => 'Dictionary :dictionary is not synchronised by the shared engine.',
    'busy' => 'This dictionary is already being synchronised.',
    'busy_request' => 'Another sync of this dictionary is running — send the request again later.',
    'started' => 'Synchronisation queued.',
    'account_deleted' => 'deleted account',
    'status' => [
        'title' => 'Last synchronisation',
        'never' => 'This dictionary has not been synchronised yet.',
        'state' => 'Status',
        'initiator' => 'Started by',
        'started_at' => 'Started',
        'finished_at' => 'Finished',
        'duration' => 'Duration',
        'duration_value' => ':seconds s',
        'result' => 'Result',
        'sync_now' => 'Synchronise now',
    ],
];
