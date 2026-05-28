<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Migration;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\ComponentMigrationsRunner;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Migration\Fixtures\TestComponentMigrationPathProvider;
use PHPUnit\Framework\TestCase;

class ComponentMigrationsTest extends TestCase
{
    use ContainerTrait;

    public function testRunnerIsRegisteredInContainer(): void
    {
        $runner = $this->get(ComponentMigrationsRunner::class);

        $this->assertInstanceOf(ComponentMigrationsRunner::class, $runner);
    }

    public function testTaggedProviderIsCollectedByRunner(): void
    {
        $this->createContainer();
        $this->loadYamlFixture(__DIR__ . '/Fixtures');
        $this->compileContainer();

        $runner = $this->get(ComponentMigrationsRunner::class);

        $prop = new \ReflectionProperty($runner, 'providers');
        $prop->setAccessible(true);
        $providers = iterator_to_array($prop->getValue($runner), false);

        $configPaths = array_map(fn($p) => $p->getMigrationConfigPath(), $providers);

        $this->assertContains(TestComponentMigrationPathProvider::CONFIG_PATH, $configPaths);
    }
}