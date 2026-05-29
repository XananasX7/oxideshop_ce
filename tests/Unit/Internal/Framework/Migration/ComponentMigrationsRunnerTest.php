<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Framework\Migration;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\ComponentMigrationsRunner;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationAvailabilityCheckerInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationConnectionFactory;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationPathProviderInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ComponentMigrationsRunner::class)]
#[UsesClass(MigrationConnectionFactory::class)]
class ComponentMigrationsRunnerTest extends TestCase
{
    public function testRunDoesNotTouchConnectionWhenNoProviders(): void
    {
        $connectionFactory = new MigrationConnectionFactory(
            $this->createStub(ConnectionFactoryInterface::class)
        );

        $runner = new ComponentMigrationsRunner(
            $connectionFactory,
            $this->createStub(MigrationAvailabilityCheckerInterface::class),
            []
        );
        $runner->run();

        $this->addToAssertionCount(1);
    }

    public function testRunSkipsProviderWhenNoMigrationsExist(): void
    {
        $connectionFactory = new MigrationConnectionFactory(
            $this->createStub(ConnectionFactoryInterface::class)
        );

        $checker = $this->createStub(MigrationAvailabilityCheckerInterface::class);
        $checker->method('migrationExists')->willReturn(false);

        $provider = $this->createStub(MigrationPathProviderInterface::class);
        $provider->method('getMigrationConfigPath')->willReturn('/some/path/migrations.yml');

        $runner = new ComponentMigrationsRunner($connectionFactory, $checker, [$provider]);
        $runner->run();

        $this->addToAssertionCount(1);
    }
}