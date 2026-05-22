<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

interface MigrationPathProviderInterface
{
    public function getMigrationConfigPath(): string;

    public function getSuiteName(): string;
}