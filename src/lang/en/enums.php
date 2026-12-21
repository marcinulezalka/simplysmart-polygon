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
        'pending' => 'Waiting for an administrator',
        'approved' => 'Approved, queued',
        'done' => 'Done',
        'failed' => 'Failed',
        'rejected' => 'Rejected',
    ],

    'dictionary_sync_status' => [
        'running' => 'In progress',
        'completed' => 'Completed',
        'failed' => 'Failed',
    ],

    'dictionary_sync_trigger' => [
        'zone' => 'Zone account',
        'admin' => 'Administrator',
        'schedule' => 'Schedule',
        'request' => 'Approved request',
    ],

    'tax_rate_exempt_short' => 'exempt',
    'record_status' => [
        'draft' => 'Draft',
        'pending' => 'Pending',
        'active' => 'Active',
        'blocked' => 'Blocked',
        'migrating' => 'Migrating',
        'quarantined' => 'Quarantined',
        'archived' => 'Archived',
    ],
    'tax_rate_type' => [
        'standard' => 'Standard',
        'reduced' => 'Reduced',
        'super-reduced' => 'Super reduced',
        'zero' => 'Zero',
        'exempt' => 'Exempt',
    ],
    'measure_unit_kind' => [
        'count' => 'Count',
        'mass' => 'Mass',
        'length' => 'Length',
        'area' => 'Area',
        'volume' => 'Volume',
        'time' => 'Time',
        'energy' => 'Energy',
        'service' => 'Service',
        'packaging' => 'Packaging',
    ],
    'resource_kind' => [
        'room' => 'Room',
        'equipment' => 'Equipment',
        'other' => 'Other resource',
    ],
    'color_theme' => [
        'auto' => 'Automatic',
        'light' => 'Light',
        'dark' => 'Dark',
        'wcag' => 'WCAG',
        'wcag-contrast' => 'WCAG high contrast',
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
        'a' => 'Standard',
        'aa' => 'Enlarged',
        'aaa' => 'Greatly enlarged',
    ],
    'booking_status' => [
        'booked' => 'booked',
        'confirmed' => 'confirmed',
        'completed' => 'completed',
        'cancelled' => 'cancelled',
        'no_show' => 'no-show',
    ],
    'lease_mode' => [
        'windows' => 'exclusive windows',
        'on_demand' => 'on demand (free slots)',
    ],
    'lease_access' => [
        'book' => 'booking',
        'view' => 'schedule view',
        'wallboard' => 'public board',
    ],
    'contract_status' => [
        'upcoming' => 'upcoming',
        'active' => 'in force',
        'expired' => 'expired',
    ],
    'continent' => [
        'europe' => 'Europe',
        'asia' => 'Asia',
        'north-america' => 'North America',
        'south-america' => 'South America',
        'africa' => 'Africa',
        'oceania' => 'Oceania',
        'antarctica' => 'Antarctica',
    ],
    'task_status' => [
        'open' => 'Open',
        'in_progress' => 'In progress',
        'check' => 'To check',
        'done' => 'Done',
        'stopped' => 'Stopped',
        'terminated' => 'Terminated',
        'deleted' => 'Deleted',
        'wont_fix' => "Won't fix",
    ],
    'task_kind' => [
        'plain' => 'Report',
        'fix' => 'Fix',
        'bug' => 'Bug',
    ],
    'peripheral_kind' => [
        'camera' => 'Camera',
        'scanner' => 'Scanner',
        'printer' => 'Printer',
    ],
    'consent_decision' => [
        'accepted' => 'Accepted all',
        'rejected' => 'Necessary only',
        'customized' => 'Custom choice',
    ],
    'exchange_rate_source' => [
        'nbp' => 'NBP (table A)',
        'manual' => 'manual',
    ],
    'holiday_source' => [
        'nager' => 'holiday calendar',
        'manual' => 'manual',
    ],
    'invoicing_provider' => [
        'fakturownia' => 'Fakturownia',
    ],
    'invoice_kind' => [
        'correction' => 'correction invoice',
        'vat' => 'VAT invoice',
        'proforma' => 'pro forma',
    ],
    'invoice_status' => [
        'draft' => 'draft',
        'queued' => 'queued for sending',
        'sent' => 'sent',
        'failed' => 'sending failed',
    ],
    'invoice_source' => [
        'local' => 'issued in the application',
        'fakturownia' => 'from Fakturownia',
    ],
    'invoicing_sync_trigger' => [
        'automatic' => 'automatic',
        'manual' => 'on demand',
    ],
    'invoice_tax' => [
        'rate' => 'VAT rate',
        'exempt' => 'exempt',
        'not_applicable' => 'not applicable',
    ],
    'payment_method' => [
        'transfer' => 'bank transfer',
        'cash' => 'cash',
        'card' => 'card',
    ],
    'event_channel' => [
        'history' => 'Change history',
        'notification' => 'Notification',
        'security' => 'Security',
        'api' => 'API',
    ],
    'floating_panel_position' => [
        'top-left' => 'Top left corner',
        'top-center' => 'Top centre',
        'top-right' => 'Top right corner',
        'middle-left' => 'Middle left',
        'middle-right' => 'Middle right',
        'bottom-left' => 'Bottom left corner',
        'bottom-center' => 'Bottom centre',
        'bottom-right' => 'Bottom right corner',
    ],
    'mail_encryption' => [
        'ssl' => 'SSL',
        'tls' => 'TLS',
        'none' => 'None',
    ],
    'whistleblowing_category' => [
        'corruption' => 'Corruption',
        'public_procurement' => 'Public procurement',
        'financial_services' => 'Financial services, products and markets',
        'money_laundering' => 'Anti-money laundering and terrorist financing',
        'product_safety' => 'Product safety and compliance',
        'transport_safety' => 'Transport safety',
        'environment' => 'Environmental protection',
        'nuclear_safety' => 'Radiation protection and nuclear safety',
        'food_safety' => 'Food and feed safety',
        'animal_health' => 'Animal health and welfare',
        'public_health' => 'Public health',
        'consumer_protection' => 'Consumer protection',
        'privacy' => 'Privacy and personal data protection',
        'network_security' => 'Network and information systems security',
        'public_finances' => 'Financial interests of the State Treasury, local government and the EU',
        'internal_market' => 'EU internal market (competition, state aid, taxes)',
        'human_rights' => 'Constitutional freedoms and human and civil rights',
        'internal_rules' => 'Internal rules and ethical standards of the organization',
        'other' => 'Other',
    ],
    'whistleblowing_status' => [
        'received' => 'Received',
        'acknowledged' => 'Acknowledged',
        'in_progress' => 'Follow-up',
        'closed' => 'Closed',
    ],
];
