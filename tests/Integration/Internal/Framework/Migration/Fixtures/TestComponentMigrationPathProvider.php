<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Framework\Migration\Fixtures;

use OxidEsales\EshopCommunity\Internal\Framework\Migration\MigrationPathProviderInterface;

class TestComponentMigrationPathProvider implements MigrationPathProviderInterface
{
    public const SUITE_NAME = 'test-component';
    public const CONFIG_PATH = '/test/component/migration/migrations.yml';

    public function getMigrationConfigPath(): string
    {
        return self::CONFIG_PATH;
    }

    public function getSuiteName(): string
    {
        return self::SUITE_NAME;
    }
}