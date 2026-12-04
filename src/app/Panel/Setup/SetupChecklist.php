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

namespace Simplysmart\Polygon\Panel\Setup;

use Illuminate\Contracts\Routing\UrlGenerator;
use Illuminate\Routing\Router;
use Simplysmart\Polygon\Panel\PanelScreen;

/**
 * Lista konfiguracji systemu na pulpicie panelu: zadania SetupStep, które konto może otworzyć (uprawnienie i istniejąca
 * trasa), z adresem sekcji i stanem z SetupProgress.
 */
final readonly class SetupChecklist
{
    public function __construct(
        private PanelScreen $screen,
        private SetupProgress $progress,
        private UrlGenerator $url,
        private Router $router,
    ) {}

    /**
     * @return list<array{step: SetupStep, url: string, done: bool}>
     */
    public function items(): array
    {
        $items = [];

        foreach (SetupStep::cases() as $step) {
            [$route, $parameters] = $step->route();
            $name = $this->screen->route($route);
            $permission = $step->permission();

            if (! $this->router->has($name) || ($permission !== null && ! $this->screen->can($permission))) {
                continue;
            }

            $items[] = ['step' => $step, 'url' => $this->url->route($name, $parameters), 'done' => $this->progress->done($step)];
        }

        return $items;
    }
}
