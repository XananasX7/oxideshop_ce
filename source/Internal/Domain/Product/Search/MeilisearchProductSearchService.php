<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search;

use Meilisearch\Client;
use Meilisearch\Exceptions\ApiException;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event\AfterProductSearchEvent;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event\BeforeProductSearchEvent;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Framework\Search\Sorting;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

readonly class MeilisearchProductSearchService implements ProductSearchServiceInterface
{
    public function __construct(
        private Client $client,
        private EventDispatcherInterface $eventDispatcher,
        private bool $ollamaEnabled,
    ) {
    }

    public function search(ProductSearchCriteria $criteria, array $context = []): ProductSearchResult
    {
        $this->eventDispatcher->dispatch(new BeforeProductSearchEvent($criteria, $context));

        $result = $this->searchInMeilisearch($criteria);

        $this->eventDispatcher->dispatch(new AfterProductSearchEvent($criteria, $result, $context));

        return $result;
    }

    private function searchInMeilisearch(ProductSearchCriteria $criteria): ProductSearchResult
    {
        $index = $this->client->index('products_' . Registry::getLang()->getBaseLanguage());

        $term = $criteria->getTerm()->isEmpty() ? '' : $criteria->getTerm()->getValue();

        $searchParams = [
            'limit'  => $criteria->getPagination()->getLimit(),
            'offset' => $criteria->getPagination()->getOffset(),
            'filter' => $this->buildFilters($criteria),
            'sort'   => $this->buildSorting($criteria),
        ];

        if ($this->ollamaEnabled) {
            $searchParams['hybrid'] = [
                'embedder'      => 'ollama',
                'semanticRatio' => 0.5,
            ];
        }

        try {
            $hits = $index->search($term, $searchParams);
        } catch (ApiException $e) {
            if ($e->getCode() === 404) {
                return new ProductSearchResult([], 0);
            }
            throw $e;
        }

        $ids = array_map(
            fn(array $hit) => Id::fromString($hit['id']),
            $hits->getHits()
        );

        return new ProductSearchResult($ids, $hits->getTotalHits() ?? 0);
    }

    private function buildFilters(ProductSearchCriteria $criteria): array
    {
        $filters = ['active = true', 'issearch = true'];

        foreach ($criteria->getFilters() as $filter) {
            $value = $filter->getValues()[0] ?? null;
            if ($value === null) {
                continue;
            }

            match ($filter->getField()) {
                'oxcatnid'         => $filters[] = "category_ids = \"$value\"",
                'oxvendorid'       => $filters[] = "vendor_id = \"$value\"",
                'oxmanufacturerid' => $filters[] = "manufacturer_id = \"$value\"",
                default            => null,
            };
        }

        return $filters;
    }

    private function buildSorting(ProductSearchCriteria $criteria): array
    {
        return array_map(
            fn(Sorting $sort) => $sort->getField() . ':' . strtolower($sort->getDirection()->value),
            $criteria->getSorting()
        );
    }
}
