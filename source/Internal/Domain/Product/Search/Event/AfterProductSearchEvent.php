<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchResult;
use Symfony\Contracts\EventDispatcher\Event;

class AfterProductSearchEvent extends Event
{
    public function __construct(private ProductSearchResult $searchResult)
    {
    }

    public function getSearchResult(): ProductSearchResult
    {
        return $this->searchResult;
    }

    public function setSearchResult(ProductSearchResult $searchResult): void
    {
        $this->searchResult = $searchResult;
    }
}
