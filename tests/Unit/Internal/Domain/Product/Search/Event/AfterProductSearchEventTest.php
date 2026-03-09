<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search\Event;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event\AfterProductSearchEvent;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchResult;
use PHPUnit\Framework\TestCase;

final class AfterProductSearchEventTest extends TestCase
{
    public function testGetSearchResult(): void
    {
        $result = new ProductSearchResult([], 0);
        $event = new AfterProductSearchEvent($result);

        $this->assertSame($result, $event->getSearchResult());
    }

    public function testSetSearchResultReplacesResult(): void
    {
        $result = new ProductSearchResult([], 0);
        $newResult = new ProductSearchResult([], 5);
        $event = new AfterProductSearchEvent($result);

        $event->setSearchResult($newResult);

        $this->assertSame($newResult, $event->getSearchResult());
    }
}
