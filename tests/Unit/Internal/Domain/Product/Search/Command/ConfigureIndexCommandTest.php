<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search\Command;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Command\ConfigureIndexCommand;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\MeilisearchIndexConfigurator;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ShopLanguageIdsProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ConfigureIndexCommandTest extends TestCase
{
    public function testExecuteConfiguresAllLanguagesFromProvider(): void
    {
        $configurator = $this->createMock(MeilisearchIndexConfigurator::class);
        $configurator->expects($this->exactly(2))
            ->method('configure')
            ->willReturnCallback(function (int $languageId) {
                static $calls = [];
                $calls[] = $languageId;
                if (count($calls) === 2) {
                    $this->assertSame([0, 1], $calls);
                }
            });

        $provider = $this->createMock(ShopLanguageIdsProvider::class);
        $provider->method('getLanguageIds')->willReturn([0, 1]);

        $tester = new CommandTester(new ConfigureIndexCommand($configurator, $provider));
        $tester->execute([]);
    }

    public function testExecuteReturnsSuccess(): void
    {
        $configurator = $this->createMock(MeilisearchIndexConfigurator::class);

        $provider = $this->createMock(ShopLanguageIdsProvider::class);
        $provider->method('getLanguageIds')->willReturn([0]);

        $tester = new CommandTester(new ConfigureIndexCommand($configurator, $provider));
        $exitCode = $tester->execute([]);

        $this->assertSame(Command::SUCCESS, $exitCode);
    }

    public function testExecuteOutputsConfiguredIndexName(): void
    {
        $configurator = $this->createMock(MeilisearchIndexConfigurator::class);

        $provider = $this->createMock(ShopLanguageIdsProvider::class);
        $provider->method('getLanguageIds')->willReturn([1]);

        $tester = new CommandTester(new ConfigureIndexCommand($configurator, $provider));
        $tester->execute([]);

        $this->assertStringContainsString('products_1', $tester->getDisplay());
    }
}
