<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Migration\Command;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\Command\MigrateCommand;
use OxidEsales\EshopCommunity\Internal\Framework\Migration\ComponentMigrationsRunner;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class MigrateCommandTest extends TestCase
{
    use ContainerTrait;

    public function testComponentRunnerIsCalledOnCommandRun(): void
    {
        $runner = $this->createMock(ComponentMigrationsRunner::class);
        $runner->expects($this->once())->method('run');

        $tester = new CommandTester(new MigrateCommand($runner));
        $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $tester->getStatusCode());
    }

    public function testCommandIsRegisteredInContainer(): void
    {
        $command = $this->get(MigrateCommand::class);

        $this->assertInstanceOf(MigrateCommand::class, $command);
        $this->assertSame('oe:migrate:components', $command->getName());
    }
}