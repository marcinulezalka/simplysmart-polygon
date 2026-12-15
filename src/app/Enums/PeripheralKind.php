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

namespace Simplysmart\Polygon\Enums;

use Simplysmart\Polygon\Contracts\HasLabel;
use Simplysmart\Polygon\Localization\PackageText;

/**
 * Rodzaj urządzenia peryferyjnego stacji (kolumna `kind` tabeli `<strefa>_trusted_peripherals`). Przeglądarka
 * wykrywa i uruchamia tylko kamerę (identyfikator `hardware_id` z `MediaDeviceInfo.deviceId`); skaner i drukarka
 * są wpisem ewidencyjnym z samą nazwą. Teksty: `enums.peripheral_kind.<value>`.
 */
enum PeripheralKind: string implements HasLabel
{
    case Camera = 'camera';
    case Scanner = 'scanner';
    case Printer = 'printer';

    /**
     * Czy urządzenie ma identyfikator z przeglądarki (wymagany przy zgłoszeniu).
     */
    public function detectedByBrowser(): bool
    {
        return $this === self::Camera;
    }

    public function label(): string
    {
        return PackageText::get('enums.peripheral_kind.' . $this->value);
    }
}
