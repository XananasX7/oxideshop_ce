<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductDocument;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;

readonly class ProductDocumentDao implements ProductDocumentDaoInterface
{
    public function __construct(
        private QueryBuilderFactoryInterface $queryBuilderFactory,
        private ShopAdapterInterface $shopAdapter,
        private ContextInterface $context,
    ) {
    }

    public function find(string $productId, int $languageId): ?ProductDocument
    {
        $shopId = $this->context->getCurrentShopId();
        $articleView = $this->shopAdapter->generateDatabaseViewName('oxarticles', $languageId, $shopId);
        $artextView = $this->shopAdapter->generateDatabaseViewName('oxartextends', $languageId, $shopId);

        $row = $this->queryBuilderFactory->create()
            ->select(
                "$articleView.oxid AS oxid",
                "$articleView.oxtitle AS oxtitle",
                "$articleView.oxshortdesc AS oxshortdesc",
                "$artextView.oxlongdesc AS oxlongdesc",
                "$articleView.oxprice AS oxprice",
                "$articleView.oxactive AS oxactive",
                "$articleView.oxissearch AS oxissearch",
                "$articleView.oxvendorid AS oxvendorid",
                "$articleView.oxmanufacturerid AS oxmanufacturerid",
            )
            ->from($articleView)
            ->leftJoin($articleView, $artextView, $artextView, "$articleView.oxid = $artextView.oxid")
            ->where("$articleView.oxid = :oxid")
            ->andWhere("$articleView.oxshopid = :shopId")
            ->andWhere("$articleView.oxparentid = ''")
            ->setParameter('oxid', $productId)
            ->setParameter('shopId', $shopId)
            ->executeQuery()
            ->fetchAssociative();

        if ($row === false) {
            return null;
        }

        $categoryIds = $this->queryBuilderFactory->create()
            ->select('oxcatnid')
            ->from('oxobject2category')
            ->where('oxobjectid = :oxid')
            ->setParameter('oxid', $productId)
            ->executeQuery()
            ->fetchFirstColumn();

        return new ProductDocument(
            id: $row['oxid'],
            title: $row['oxtitle'],
            shortDesc: $row['oxshortdesc'],
            longDesc: strip_tags((string) $row['oxlongdesc']),
            price: (float) $row['oxprice'],
            active: (bool) $row['oxactive'],
            isSearch: (bool) $row['oxissearch'],
            vendorId: $row['oxvendorid'],
            manufacturerId: $row['oxmanufacturerid'],
            categoryIds: $categoryIds,
        );
    }
}
