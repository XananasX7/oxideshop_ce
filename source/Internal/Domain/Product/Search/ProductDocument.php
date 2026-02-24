<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search;

readonly class ProductDocument
{
    public function __construct(
        public string $id,
        public string $title,
        public string $shortDesc,
        public string $longDesc,
        public float $price,
        public bool $active,
        public bool $isSearch,
        public string $vendorId,
        public string $manufacturerId,
        public array $categoryIds,
    ) {
    }
}
