<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search\Command;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Command\ReindexProductsCommand;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductIndexerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ReindexProductsCommandTest extends TestCase
{
    public function testExecuteCallsReindexAll(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);
        $indexer->expects($this->once())->method('reindexAll');

        $tester = new CommandTester(new ReindexProductsCommand($indexer));
        $tester->execute([]);
    }

    public function testExecuteReturnsSuccess(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);

        $tester = new CommandTester(new ReindexProductsCommand($indexer));
        $exitCode = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $exitCode);
    }

    public function testExecuteOutputsDoneMessage(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);

        $tester = new CommandTester(new ReindexProductsCommand($indexer));
        $tester->execute([]);

        $this->assertStringContainsString('Done.', $tester->getDisplay());
    }
}
