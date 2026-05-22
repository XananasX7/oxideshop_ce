<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Migration\Command;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\Command\MigrateCommand;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationExecutorInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[CoversClass(MigrateCommand::class)]
class MigrateCommandTest extends TestCase
{
    use ContainerTrait;

    public function testMigrationExecutorIsCalledOnCommandRun(): void
    {
        $executor = $this->createMock(MigrationExecutorInterface::class);
        $executor->expects($this->once())->method('execute');

        $tester = new CommandTester(new MigrateCommand($executor));
        $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
    }

    public function testCommandIsRegisteredInContainer(): void
    {
        $command = $this->get(MigrateCommand::class);

        $this->assertInstanceOf(MigrateCommand::class, $command);
        $this->assertSame('oe:migrate', $command->getName());
    }
}