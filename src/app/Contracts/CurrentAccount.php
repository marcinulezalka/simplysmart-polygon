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

namespace Simplysmart\Polygon\Contracts;

use Simplysmart\Polygon\Models\ZoneAccount;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

/**
 * Konto zalogowane w strefie bieżącego żądania (zawsze w jej jawnie nazwanym guardzie); jedno miejsce tej reguły
 * dla middleware, kontrolerów i layoutu.
 */
interface CurrentAccount
{
    /**
     * Konto strefy albo null (gość, strefa bez logowania, żądanie poza strefą).
     */
    public function get(): ?SignInAccount;

    /**
     * Identyfikator konta albo null.
     */
    public function id(): int|string|null;

    /**
     * Konto strefy z modelem Models\ZoneAccount (role spatie).
     *
     * @throws AccessDeniedHttpException Gdy żądanie nie ma takiego konta.
     */
    public function require(): ZoneAccount;

    /**
     * Konto strefy z modelem danej klasy — jedno miejsce zawężenia konta do modelu strefy dla kontekstów paczek.
     *
     * @template TAccount of ZoneAccount
     *
     * @param class-string<TAccount> $class
     *
     * @return TAccount
     *
     * @throws AccessDeniedHttpException Gdy żądanie nie ma konta tej klasy.
     */
    public function requireOf(string $class): ZoneAccount;
}
