<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Framework\Migration;

use OxidEsales\DoctrineMigrationWrapper\MigrationsPathProvider;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationPathProviderInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\TaggedMigrationsPathProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TaggedMigrationsPathProvider::class)]
class TaggedMigrationsPathProviderTest extends TestCase
{
    public function testReturnsInnerPathsWhenNoComponentProviders(): void
    {
        $inner = $this->createInnerWithPaths(['CE' => '/ce/migrations.yml']);

        $provider = new TaggedMigrationsPathProvider($inner, []);

        $this->assertSame(['CE' => '/ce/migrations.yml'], $provider->getMigrationsPath());
    }

    public function testComponentPathIsAppendedToInnerPaths(): void
    {
        $inner = $this->createInnerWithPaths(['CE' => '/ce/migrations.yml']);
        $component = $this->createComponentProvider('my-component', '/component/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$component]);

        $this->assertSame(
            ['CE' => '/ce/migrations.yml', 'my-component' => '/component/migrations.yml'],
            $provider->getMigrationsPath()
        );
    }

    public function testMultipleComponentPathsAreAllAppended(): void
    {
        $inner = $this->createInnerWithPaths(['CE' => '/ce/migrations.yml']);
        $componentA = $this->createComponentProvider('vendor-a/component', '/a/migrations.yml');
        $componentB = $this->createComponentProvider('vendor-b/component', '/b/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$componentA, $componentB]);

        $this->assertSame(
            [
                'CE' => '/ce/migrations.yml',
                'vendor-a/component' => '/a/migrations.yml',
                'vendor-b/component' => '/b/migrations.yml',
            ],
            $provider->getMigrationsPath()
        );
    }

    public function testComponentIsIncludedWhenEditionMatchesSuiteName(): void
    {
        $inner = $this->createInnerWithPaths([], 'my-component');
        $component = $this->createComponentProvider('my-component', '/component/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$component]);

        $this->assertSame(
            ['my-component' => '/component/migrations.yml'],
            $provider->getMigrationsPath('my-component')
        );
    }

    public function testComponentIsIncludedWhenEditionMatchesSuiteNameCaseInsensitively(): void
    {
        $inner = $this->createInnerWithPaths([], 'my-component');
        $component = $this->createComponentProvider('My-Component', '/component/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$component]);

        $this->assertSame(
            ['My-Component' => '/component/migrations.yml'],
            $provider->getMigrationsPath('my-component')
        );
    }

    public function testComponentIsExcludedWhenEditionDoesNotMatchSuiteName(): void
    {
        $inner = $this->createInnerWithPaths(['CE' => '/ce/migrations.yml'], 'CE');
        $component = $this->createComponentProvider('my-component', '/component/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$component]);

        $this->assertSame(
            ['CE' => '/ce/migrations.yml'],
            $provider->getMigrationsPath('CE')
        );
    }

    public function testThrowsWhenComponentSuiteNameCollidesWithInnerPath(): void
    {
        $inner = $this->createInnerWithPaths(['CE' => '/ce/migrations.yml']);
        $component = $this->createComponentProvider('CE', '/component/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$component]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('"CE"');

        $provider->getMigrationsPath();
    }

    public function testThrowsWhenComponentSuiteNameCollidesWithInnerPathCaseInsensitively(): void
    {
        $inner = $this->createInnerWithPaths(['CE' => '/ce/migrations.yml']);
        $component = $this->createComponentProvider('ce', '/component/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$component]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('"ce"');

        $provider->getMigrationsPath();
    }

    public function testThrowsWhenTwoComponentsShareTheSameSuiteName(): void
    {
        $inner = $this->createInnerWithPaths([]);
        $componentA = $this->createComponentProvider('duplicate', '/a/migrations.yml');
        $componentB = $this->createComponentProvider('duplicate', '/b/migrations.yml');

        $provider = new TaggedMigrationsPathProvider($inner, [$componentA, $componentB]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('"duplicate"');

        $provider->getMigrationsPath();
    }

    private function createInnerWithPaths(array $paths, ?string $edition = null): MigrationsPathProvider
    {
        $inner = $this->createMock(MigrationsPathProvider::class);
        $matcher = $edition !== null ? $this->identicalTo($edition) : $this->isNull();
        $inner->method('getMigrationsPath')->with($matcher)->willReturn($paths);

        return $inner;
    }

    private function createComponentProvider(string $suiteName, string $configPath): MigrationPathProviderInterface
    {
        $provider = $this->createStub(MigrationPathProviderInterface::class);
        $provider->method('getSuiteName')->willReturn($suiteName);
        $provider->method('getMigrationConfigPath')->willReturn($configPath);

        return $provider;
    }
}