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
     * Management panel of the `polygon` zone (layouts/panel.blade.php, Panel\PanelNavigation).
     */
    'skip' => 'Skip to content',
    'navigation' => 'Panel navigation',
    'dashboard_intro' => 'Choose the area you want to manage.',
    'groups' => [
        'overview' => 'Overview',
        'management' => 'Management',
        'settings' => 'Settings',
        'help' => 'Help',
    ],
    'sections' => [
        'dashboard' => ['label' => 'Dashboard', 'description' => 'Overview of the management panel.'],
        'zones' => ['label' => 'Zones and accounts', 'description' => 'Application zones, their accounts and access.'],
        'organizations' => ['label' => 'Organizations', 'description' => 'Organization tree, units, members and brand marks.'],
        'administrators' => ['label' => 'Administrators', 'description' => 'Panel accounts and their roles.'],
        'audit' => ['label' => 'Event log', 'description' => 'Who changed what and when.'],
        'dictionaries' => ['label' => 'Dictionaries', 'description' => 'Countries, languages, currencies with rates, holidays, VAT rates and units.'],
        'dictionary_updates' => ['label' => 'Update requests', 'description' => 'Zone requests to update dictionaries, awaiting approval.'],
        'legal_documents' => ['label' => 'Legal documents', 'description' => 'Privacy policy, cookie policy and GDPR notice in versions.'],
        'docs' => ['label' => 'Documentation', 'description' => 'Wiki, technical documentation and design system.'],
    ],

];
