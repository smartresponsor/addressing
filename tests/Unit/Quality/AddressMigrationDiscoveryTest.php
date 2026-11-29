<?php

declare(strict_types=1);

namespace App\Addressing\Tests\Unit\Quality;

use Doctrine\Migrations\Finder\GlobFinder;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

final class AddressMigrationDiscoveryTest extends TestCase
{
    public function testConfiguredNamespaceDiscoversEveryMigrationClass(): void
    {
        $root = dirname(__DIR__, 3);
        $config = Yaml::parseFile($root.'/config/packages/doctrine_migrations.yaml');
        $paths = $config['doctrine_migrations']['migrations_paths'];
        $namespace = 'App\\Addressing\\Migrations';
        self::assertSame([$namespace => '%kernel.project_dir%/migrations'], $paths);

        $directory = $root.'/migrations';
        $files = glob($directory.'/Version*.php') ?: [];
        self::assertNotEmpty($files);
        $expected = array_map(static fn (string $file): string => $namespace.'\\'.basename($file, '.php'), $files);
        $actual = (new GlobFinder())->findMigrations($directory, array_key_first($paths));
        sort($expected);
        sort($actual);
        self::assertSame($expected, $actual);
    }
}
