<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer;

use Meilisearch\Client;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductDocument;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;

readonly class ProductIndexer implements ProductIndexerInterface
{
    public function __construct(
        private Client $client,
        private ProductDocumentDaoInterface $documentDao,
        private ShopLanguageIdsProvider $languageIdsProvider,
        private QueryBuilderFactoryInterface $queryBuilderFactory,
    ) {
    }

    public function index(string $productId): void
    {
        foreach ($this->languageIdsProvider->getLanguageIds() as $languageId) {
            $document = $this->documentDao->find($productId, $languageId);

            if ($document === null) {
                continue;
            }

            $this->client
                ->index("products_$languageId")
                ->addDocuments([$this->toMeilisearchDocument($document)], 'id');
        }
    }

    public function delete(string $productId): void
    {
        foreach ($this->languageIdsProvider->getLanguageIds() as $languageId) {
            $this->client
                ->index("products_$languageId")
                ->deleteDocument($productId);
        }
    }

    private function toMeilisearchDocument(ProductDocument $document): array
    {
        return [
            'id'              => $document->id,
            'title'           => $document->title,
            'short_desc'      => $document->shortDesc,
            'long_desc'       => $document->longDesc,
            'price'           => $document->price,
            'active'          => $document->active,
            'issearch'        => $document->isSearch,
            'vendor_id'       => $document->vendorId,
            'manufacturer_id' => $document->manufacturerId,
            'category_ids'    => $document->categoryIds,
        ];
    }

    public function reindexAll(): void
    {
        $ids = $this->queryBuilderFactory->create()
            ->select('oxid')
            ->from('oxarticles')
            ->where("oxparentid = ''")
            ->executeQuery()
            ->fetchFirstColumn();

        foreach ($ids as $id) {
            $this->index((string) $id);
        }
    }
}
