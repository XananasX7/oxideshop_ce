<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Framework\Migration;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\ComponentMigrationsRunner;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationConnectionFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ComponentMigrationsRunner::class)]
class ComponentMigrationsRunnerTest extends TestCase
{
    public function testRunDoesNotTouchConnectionWhenNoProviders(): void
    {
        $connectionFactory = $this->createMock(MigrationConnectionFactory::class);
        $connectionFactory->expects($this->never())->method('getConnection');

        $runner = new ComponentMigrationsRunner($connectionFactory, []);
        $runner->run();

        $this->addToAssertionCount(1);
    }
}