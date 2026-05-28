<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

use Doctrine\DBAL\Connection;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use RuntimeException;

final class MigrationConnectionFactory
{
    public function __construct(private readonly ConnectionFactoryInterface $inner)
    {
    }

    public function getConnection(): Connection
    {
        $connection = $this->inner->create();

        if (!$connection instanceof Connection) {
            throw new RuntimeException(
                sprintf('Expected %s but got %s.', Connection::class, get_class($connection))
            );
        }

        return $connection;
    }
}