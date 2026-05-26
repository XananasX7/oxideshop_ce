<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

use OxidEsales\DoctrineMigrationWrapper\MigrationsBuilder;
use OxidEsales\DoctrineMigrationWrapper\MigrationsPathProviderInterface;
use OxidEsales\Facts\Facts;

class ComponentAwareMigrationsBuilder extends MigrationsBuilder
{
    public function __construct(private TaggedMigrationsPathProvider $pathProvider)
    {
    }

    protected function createPathProvider(Facts $facts): MigrationsPathProviderInterface
    {
        return $this->pathProvider;
    }
}