<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

use OxidEsales\DoctrineMigrationWrapper\MigrationAvailabilityChecker;

final class DoctrineMigrationAvailabilityChecker implements MigrationAvailabilityCheckerInterface
{
    public function __construct(private readonly MigrationAvailabilityChecker $checker)
    {
    }

    public function migrationExists(string $pathToConfiguration): bool
    {
        return $this->checker->migrationExists($pathToConfiguration);
    }
}