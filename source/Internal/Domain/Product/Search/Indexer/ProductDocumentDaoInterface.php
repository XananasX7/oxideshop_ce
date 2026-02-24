<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductDocument;

interface ProductDocumentDaoInterface
{
    /** Returns null when the product does not exist or is a variant */
    public function find(string $productId, int $languageId): ?ProductDocument;
}
