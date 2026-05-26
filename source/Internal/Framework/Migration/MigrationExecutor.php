<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

use OxidEsales\DoctrineMigrationWrapper\Migrations;

readonly class MigrationExecutor implements MigrationExecutorInterface
{
    public function __construct(private ComponentAwareMigrationsBuilder $builder)
    {
    }

    public function execute(): void
    {
        $this->builder->build()->execute(Migrations::MIGRATE_COMMAND);
    }
}