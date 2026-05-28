<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Framework\Migration;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Driver\Connection as DriverConnection;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationConnectionFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(MigrationConnectionFactory::class)]
class MigrationConnectionFactoryTest extends TestCase
{
    public function testReturnsConnectionFromInner(): void
    {
        $connection = $this->createStub(Connection::class);
        $inner = $this->createStub(ConnectionFactoryInterface::class);
        $inner->method('create')->willReturn($connection);

        $factory = new MigrationConnectionFactory($inner);

        $this->assertSame($connection, $factory->getConnection());
    }

    public function testThrowsWhenInnerReturnsDriverConnectionOnly(): void
    {
        $driverConnection = $this->createStub(DriverConnection::class);
        $inner = $this->createStub(ConnectionFactoryInterface::class);
        $inner->method('create')->willReturn($driverConnection);

        $factory = new MigrationConnectionFactory($inner);

        $this->expectException(\RuntimeException::class);

        $factory->getConnection();
    }
}