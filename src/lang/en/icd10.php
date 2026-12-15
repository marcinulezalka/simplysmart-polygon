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
    'import_title' => 'File import',
    'search_gov_hint' => 'Download the ICD-10 export (a ZIP file) from the Centre for Health Information Systems\' search and upload it below without unpacking it.',
    'search_gov' => 'Open the ICD-10 search (CeZ)',
    'external_window' => '(opens in a new window)',
    'import_file' => 'File (ZIP or XML from the CeZ search, or your own CSV)',
    'import_hint' => 'A ZIP or XML is the CeZ search export (read as is, no unpacking needed). CSV: columns code; name; parent code (optional). The import adds and updates codes and withdraws nothing.',
    'import' => 'Import',
    'imported' => 'ICD-10 dictionary imported. :summary',
    'check_connection' => 'Check the API connection',
    'connection_ok' => 'The FHIR API connection works — the next synchronisation will fetch data over the API.',
    'connection_failed' => 'The FHIR API connection is down — the next synchronisation will fetch data from an RSK3 file.',
    'sync_source_api' => 'Last synchronisation: data from the FHIR API.',
    'sync_source_file' => 'Last synchronisation: data from an RSK3 file (the FHIR API was unavailable).',
];
