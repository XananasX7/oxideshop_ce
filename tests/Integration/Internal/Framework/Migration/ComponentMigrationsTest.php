<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Migration;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\TaggedMigrationsPathProvider;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Migration\Fixtures\TestComponentMigrationPathProvider;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TaggedMigrationsPathProvider::class)]
class ComponentMigrationsTest extends TestCase
{
    use ContainerTrait;

    public function testTaggedComponentProviderIsIncludedInMigrationPaths(): void
    {
        $this->createContainer();
        $this->loadYamlFixture(__DIR__ . '/Fixtures');
        $this->compileContainer();

        $paths = $this->get(TaggedMigrationsPathProvider::class)->getMigrationsPath();

        $this->assertArrayHasKey(TestComponentMigrationPathProvider::SUITE_NAME, $paths);
        $this->assertSame(TestComponentMigrationPathProvider::CONFIG_PATH, $paths[TestComponentMigrationPathProvider::SUITE_NAME]);
    }

    public function testEditionAndProjectPathsFromInnerProviderArePreserved(): void
    {
        $this->createContainer();
        $this->loadYamlFixture(__DIR__ . '/Fixtures');
        $this->compileContainer();

        $paths = $this->get(TaggedMigrationsPathProvider::class)->getMigrationsPath();

        $this->assertArrayHasKey('ce', $paths);
        $this->assertArrayHasKey('pr', $paths);
        $this->assertArrayHasKey(TestComponentMigrationPathProvider::SUITE_NAME, $paths);
    }

    public function testTaggedComponentProviderIsExcludedWhenFilteringByDifferentSuiteName(): void
    {
        $this->createContainer();
        $this->loadYamlFixture(__DIR__ . '/Fixtures');
        $this->compileContainer();

        $paths = $this->get(TaggedMigrationsPathProvider::class)->getMigrationsPath('CE');

        $this->assertArrayNotHasKey(TestComponentMigrationPathProvider::SUITE_NAME, $paths);
    }
}