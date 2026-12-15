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
| ICD-10 dictionary (Icd\IcdUpdater): dictionary name and the panel dictionaries tab.
*/

return [
    'label' => 'ICD-10 dictionary',
    'search' => 'Search by code or name',
    'count' => 'Found: :count (active in the dictionary: :active)',
    'code' => 'Code',
    'name' => 'Name',
    'parent' => 'Parent',
    'active' => 'Active',
    'withdrawn' => 'Withdrawn',
    'empty' => 'No codes — run a synchronisation or import a file.',
    'import_title' => 'CSV import',
    'import_file' => 'CSV file',
    'import_hint' => 'Columns: code; name; parent code (optional). The import adds and updates codes and withdraws nothing.',
    'import' => 'Import',
    'imported' => 'ICD-10 dictionary imported. :summary',
];
