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

namespace Simplysmart\Polygon\Tests\Deploy\Deployment;

use Simplysmart\Polygon\Deploy\Deployment\DeployConfigException;
use Simplysmart\Polygon\Deploy\Deployment\MissingConfigException;
use Simplysmart\Polygon\Deploy\Deployment\ProjectConfig;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Konfiguracja projektu z `infrastructure/deploy/vendors/<projekt>/<projekt>.env`, `<projekt>.env` albo
 * `<katalog>/<projekt>.env`: wartości domyślne, wymagane klucze, katalog projektu i lista projektów.
 */
final class ProjectConfigTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/project-config-' . bin2hex(random_bytes(4));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->directory));
    }

    #[Test]
    public function optional_values_fall_back_to_defaults(): void
    {
        $this->write('shop', "PREPRODUCTION_PATH=/var/www/pp-shop/\nDEPLOY_SSH=shop@prod\nDEPLOY_PATH=~/shop.pl\n");

        $config = ProjectConfig::load($this->directory, 'shop');

        $this->assertSame('/var/www/pp-shop', $config->preproductionPath);
        $this->assertSame(ProjectConfig::DEFAULT_PREPRODUCTION_PHP, $config->preproductionPhp);
        $this->assertSame(ProjectConfig::DEFAULT_PRODUCTION_PHP, $config->php);
        $this->assertNull($config->preproductionComposer);
        $this->assertNull($config->remoteComposer);
        $this->assertNull($config->githubToken);
        $this->assertNull($config->reload);
        $this->assertNull($config->preproductionReload);
        $this->assertSame([], $config->without);
        $this->assertSame('shop@prod:~/shop.pl', $config->productionTarget());
    }

    #[Test]
    public function packages_left_out_of_the_deploy_get_full_names(): void
    {
        $this->write('shop', "PREPRODUCTION_PATH=/var/www/pp-shop\nDEPLOY_SSH=shop@prod\nDEPLOY_PATH=~/shop.pl\nDEPLOY_WITHOUT=\"board, acme/extra board\"\n");

        $this->assertSame(['simplysmart/board', 'acme/extra'], ProjectConfig::load($this->directory, 'shop')->without);
    }

    #[Test]
    public function given_values_are_kept(): void
    {
        $this->write('shop', "PREPRODUCTION_PATH=/pp\nPREPRODUCTION_PHP=php85\nPREPRODUCTION_COMPOSER=/opt/c.phar\nDEPLOY_SSH=s\nDEPLOY_PATH=/app\nDEPLOY_PHP=php85\nREMOTE_COMPOSER=c.phar\nGITHUB_TOKEN=t\nDEPLOY_RELOAD=\"sudo systemctl reload php8.4-fpm\"\nPREPRODUCTION_RELOAD=reload-pp\n");

        $config = ProjectConfig::load($this->directory, 'shop');

        $this->assertSame(['php85', '/opt/c.phar', 'php85', 'c.phar', 't', 'sudo systemctl reload php8.4-fpm', 'reload-pp'], [$config->preproductionPhp, $config->preproductionComposer, $config->php, $config->remoteComposer, $config->githubToken, $config->reload, $config->preproductionReload]);
    }

    #[Test]
    public function required_values_are_reported_together_with_the_example(): void
    {
        $this->write('shop', "DEPLOY_SSH=shop@prod\n");

        $this->expectException(MissingConfigException::class);
        $this->expectExceptionMessage('PREPRODUCTION_PATH, DEPLOY_PATH. Wzór: ' . ProjectConfig::example());

        ProjectConfig::load($this->directory, 'shop');
    }

    #[Test]
    public function a_relative_preproduction_path_is_rejected(): void
    {
        $this->write('shop', "PREPRODUCTION_PATH=pp-shop\nDEPLOY_SSH=shop@prod\nDEPLOY_PATH=~/shop.pl\n");

        $this->expectException(DeployConfigException::class);
        $this->expectExceptionMessage('ścieżką bezwzględną');

        ProjectConfig::load($this->directory, 'shop');
    }

    #[Test]
    public function a_name_with_a_path_is_rejected(): void
    {
        $this->expectException(DeployConfigException::class);
        $this->expectExceptionMessage('Niepoprawna nazwa projektu');

        ProjectConfig::load($this->directory, '../shop');
    }

    #[Test]
    public function without_projects_the_example_is_suggested(): void
    {
        $this->expectException(MissingConfigException::class);
        $this->expectExceptionMessage('Podaj projekt. Utwórz plik według');

        ProjectConfig::load($this->directory, null);
    }

    #[Test]
    public function available_projects_are_sorted_env_files(): void
    {
        $this->write('shop', '');
        $this->write('blog', '');
        file_put_contents("{$this->directory}/notes.txt", '');

        $this->assertSame(['blog', 'shop'], ProjectConfig::available($this->directory));
    }

    #[Test]
    public function the_install_file_sits_next_to_the_project_config(): void
    {
        $this->write('shop', "PREPRODUCTION_PATH=/pp\nDEPLOY_SSH=s\nDEPLOY_PATH=/app\n");
        $config = ProjectConfig::load($this->directory, 'shop');

        $this->assertNull($config->installSource());

        file_put_contents("{$this->directory}/shop.json", '{}');

        $this->assertSame("{$this->directory}/shop.json", $config->installSource());
        $this->assertSame('storage/app/shop.install.json', $config->installTarget());
        $this->assertSame(['shop'], ProjectConfig::available($this->directory));
    }

    #[Test]
    public function the_project_directory_wins_over_the_flat_file(): void
    {
        $this->write('shop', "PREPRODUCTION_PATH=/flat\nDEPLOY_SSH=s\nDEPLOY_PATH=/app\n");
        mkdir("{$this->directory}/shop");
        file_put_contents("{$this->directory}/shop/shop.env", "PREPRODUCTION_PATH=/nested\nDEPLOY_SSH=s\nDEPLOY_PATH=/app\n");
        file_put_contents("{$this->directory}/shop/shop.json", '{}');
        file_put_contents("{$this->directory}/shop.json", '{}');

        $config = ProjectConfig::load($this->directory, 'shop');

        $this->assertSame('/nested', $config->preproductionPath);
        $this->assertSame("{$this->directory}/shop", $config->directory);
        $this->assertSame("{$this->directory}/shop/shop.json", $config->installSource());
    }

    #[Test]
    public function a_directory_without_its_env_file_falls_back_to_the_flat_file(): void
    {
        $this->write('shop', "PREPRODUCTION_PATH=/flat\nDEPLOY_SSH=s\nDEPLOY_PATH=/app\n");
        mkdir("{$this->directory}/shop");
        file_put_contents("{$this->directory}/shop/other.env", '');

        $config = ProjectConfig::load($this->directory, 'shop');

        $this->assertSame('/flat', $config->preproductionPath);
        $this->assertSame($this->directory, $config->directory);
    }

    #[Test]
    public function a_missing_project_names_both_layouts(): void
    {
        $this->expectException(MissingConfigException::class);
        $this->expectExceptionMessage("{$this->directory}/shop/shop.env, {$this->directory}/shop.env ani {$this->directory}/*/shop.env");

        ProjectConfig::load($this->directory, 'shop');
    }

    #[Test]
    public function available_projects_include_project_directories_once(): void
    {
        $this->write('blog', '');
        mkdir("{$this->directory}/shop");
        file_put_contents("{$this->directory}/shop/shop.env", '');
        mkdir("{$this->directory}/blog");
        file_put_contents("{$this->directory}/blog/blog.env", '');
        mkdir("{$this->directory}/empty");

        $this->assertSame(['blog', 'shop'], ProjectConfig::available($this->directory));
    }

    #[Test]
    public function a_project_config_in_another_directory_is_found_with_its_install_file(): void
    {
        mkdir("{$this->directory}/legacy");
        file_put_contents("{$this->directory}/legacy/shop.env", "PREPRODUCTION_PATH=/pp-legacy\nDEPLOY_SSH=s\nDEPLOY_PATH=/app\n");
        file_put_contents("{$this->directory}/legacy/shop.json", '{}');
        file_put_contents("{$this->directory}/legacy/legacy.env", '');

        $config = ProjectConfig::load($this->directory, 'shop');

        $this->assertSame('/pp-legacy', $config->preproductionPath);
        $this->assertSame("{$this->directory}/legacy", $config->directory);
        $this->assertSame("{$this->directory}/legacy/shop.json", $config->installSource());
        $this->assertSame(['legacy', 'shop'], ProjectConfig::available($this->directory));
    }

    #[Test]
    public function a_project_config_in_two_other_directories_is_rejected(): void
    {
        foreach (['old', 'older'] as $host) {
            mkdir("{$this->directory}/{$host}");
            file_put_contents("{$this->directory}/{$host}/shop.env", '');
        }

        $this->expectException(DeployConfigException::class);
        $this->expectExceptionMessage('Projekt shop ma konfigurację w kilku katalogach');

        ProjectConfig::load($this->directory, 'shop');
    }

    private function write(string $name, string $contents): void
    {
        file_put_contents("{$this->directory}/{$name}.env", $contents);
    }
}
