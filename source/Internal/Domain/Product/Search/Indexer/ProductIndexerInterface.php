<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer;

interface ProductIndexerInterface
{
    public function index(string $productId): void;
    public function delete(string $productId): void;
    public function reindexAll(): void;
}
