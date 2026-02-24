<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\EventSubscriber;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductIndexerInterface;
use OxidEsales\EshopCommunity\Internal\Transition\ShopEvents\AfterModelDeleteEvent;
use OxidEsales\EshopCommunity\Internal\Transition\ShopEvents\AfterModelInsertEvent;
use OxidEsales\EshopCommunity\Internal\Transition\ShopEvents\AfterModelUpdateEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ProductIndexSyncSubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly ProductIndexerInterface $indexer)
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            AfterModelInsertEvent::class => 'onModelInserted',
            AfterModelUpdateEvent::class => 'onModelUpdated',
            AfterModelDeleteEvent::class => 'onModelDeleted',
        ];
    }

    public function onModelInserted(AfterModelInsertEvent $event): void
    {
        $model = $event->getModel();
        if ($model->getCoreTableName() === 'oxarticles') {
            $this->indexer->index((string) $model->getId());
        }
    }

    public function onModelUpdated(AfterModelUpdateEvent $event): void
    {
        $model = $event->getModel();
        if ($model->getCoreTableName() === 'oxarticles') {
            $this->indexer->index((string) $model->getId());
        }
    }

    public function onModelDeleted(AfterModelDeleteEvent $event): void
    {
        $model = $event->getModel();
        if ($model->getCoreTableName() === 'oxarticles') {
            $this->indexer->delete((string) $model->getId());
        }
    }
}
