<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search\EventSubscriber;

use OxidEsales\Eshop\Core\Model\BaseModel;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\EventSubscriber\ProductIndexSyncSubscriber;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductIndexerInterface;
use OxidEsales\EshopCommunity\Internal\Transition\ShopEvents\AfterModelDeleteEvent;
use OxidEsales\EshopCommunity\Internal\Transition\ShopEvents\AfterModelInsertEvent;
use OxidEsales\EshopCommunity\Internal\Transition\ShopEvents\AfterModelUpdateEvent;
use PHPUnit\Framework\TestCase;

final class ProductIndexSyncSubscriberTest extends TestCase
{
    public function testSubscribesToExpectedEvents(): void
    {
        $events = ProductIndexSyncSubscriber::getSubscribedEvents();

        $this->assertArrayHasKey(AfterModelInsertEvent::class, $events);
        $this->assertArrayHasKey(AfterModelUpdateEvent::class, $events);
        $this->assertArrayHasKey(AfterModelDeleteEvent::class, $events);
    }

    public function testOnModelInsertedIndexesArticle(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);
        $indexer->expects($this->once())->method('index')->with('_test_id');

        $model = $this->createArticleModel('_test_id');

        (new ProductIndexSyncSubscriber($indexer))
            ->onModelInserted(new AfterModelInsertEvent($model));
    }

    public function testOnModelUpdatedIndexesArticle(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);
        $indexer->expects($this->once())->method('index')->with('_test_id');

        $model = $this->createArticleModel('_test_id');

        (new ProductIndexSyncSubscriber($indexer))
            ->onModelUpdated(new AfterModelUpdateEvent($model));
    }

    public function testOnModelDeletedDeletesArticle(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);
        $indexer->expects($this->once())->method('delete')->with('_test_id');

        $model = $this->createArticleModel('_test_id');

        (new ProductIndexSyncSubscriber($indexer))
            ->onModelDeleted(new AfterModelDeleteEvent($model));
    }

    public function testIgnoresNonArticleModelOnInsert(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);
        $indexer->expects($this->never())->method('index');

        $model = $this->createNonArticleModel();

        (new ProductIndexSyncSubscriber($indexer))
            ->onModelInserted(new AfterModelInsertEvent($model));
    }

    public function testIgnoresNonArticleModelOnUpdate(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);
        $indexer->expects($this->never())->method('index');

        $model = $this->createNonArticleModel();

        (new ProductIndexSyncSubscriber($indexer))
            ->onModelUpdated(new AfterModelUpdateEvent($model));
    }

    public function testIgnoresNonArticleModelOnDelete(): void
    {
        $indexer = $this->createMock(ProductIndexerInterface::class);
        $indexer->expects($this->never())->method('delete');

        $model = $this->createNonArticleModel();

        (new ProductIndexSyncSubscriber($indexer))
            ->onModelDeleted(new AfterModelDeleteEvent($model));
    }

    private function createArticleModel(string $id): BaseModel
    {
        $model = $this->createMock(BaseModel::class);
        $model->method('getCoreTableName')->willReturn('oxarticles');
        $model->method('getId')->willReturn($id);
        return $model;
    }

    private function createNonArticleModel(): BaseModel
    {
        $model = $this->createMock(BaseModel::class);
        $model->method('getCoreTableName')->willReturn('oxcategories');
        return $model;
    }
}
