<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Command;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\MeilisearchIndexConfigurator;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ShopLanguageIdsProvider;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ConfigureIndexCommand extends Command
{
    public function __construct(
        private readonly MeilisearchIndexConfigurator $configurator,
        private readonly ShopLanguageIdsProvider $languageIdsProvider,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription('Configure Meilisearch index attributes and Ollama embedder for product search');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        foreach ($this->languageIdsProvider->getLanguageIds() as $languageId) {
            $output->writeln("<info>Configuring index products_$languageId...</info>");
            $this->configurator->configure($languageId);
            $output->writeln("<info>Done.</info>");
        }

        return Command::SUCCESS;
    }
}
