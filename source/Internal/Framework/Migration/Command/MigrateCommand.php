<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration\Command;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\ComponentMigrationsRunner;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

final class MigrateCommand extends Command
{
    public function __construct(private readonly ComponentMigrationsRunner $componentMigrationsRunner)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription('Runs database migrations for components registered via DI tags');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->componentMigrationsRunner->run();

        (new SymfonyStyle($input, $output))->success('Component migrations executed successfully');

        return Command::SUCCESS;
    }
}