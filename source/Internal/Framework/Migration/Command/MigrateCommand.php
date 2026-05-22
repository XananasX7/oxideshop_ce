<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration\Command;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationExecutorInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class MigrateCommand extends Command
{
    public function __construct(private MigrationExecutorInterface $migrationExecutor)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription('Runs database migrations for all editions, modules and components');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->migrationExecutor->execute();

        (new SymfonyStyle($input, $output))->success('Migrations executed successfully');

        return Command::SUCCESS;
    }
}