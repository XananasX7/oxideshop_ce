<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Command;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductIndexerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class ReindexProductsCommand extends Command
{
    public function __construct(private readonly ProductIndexerInterface $indexer)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription('Reindex all products into Meilisearch');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('<info>Reindexing all products...</info>');
        $this->indexer->reindexAll();
        $output->writeln('<info>Done.</info>');

        return Command::SUCCESS;
    }
}
