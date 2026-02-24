<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search;

use Meilisearch\Client;
use Meilisearch\Endpoints\Indexes;
use Meilisearch\Exceptions\ApiException;
use Meilisearch\Search\SearchResult;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event\AfterProductSearchEvent;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Event\BeforeProductSearchEvent;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\MeilisearchProductSearchService;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchCriteria;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Search\EqualsFilter;
use OxidEsales\EshopCommunity\Internal\Framework\Search\Pagination;
use OxidEsales\EshopCommunity\Internal\Framework\Search\SearchTerm;
use OxidEsales\EshopCommunity\Internal\Framework\Search\SortDirection;
use OxidEsales\EshopCommunity\Internal\Framework\Search\Sorting;
use OxidEsales\Eshop\Core\Language;
use OxidEsales\Eshop\Core\Registry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

final class MeilisearchProductSearchServiceTest extends TestCase
{
    private Client $client;
    private Indexes $index;
    private EventDispatcherInterface $eventDispatcher;

    protected function setUp(): void
    {
        parent::setUp();

        $this->index = $this->createMock(Indexes::class);
        $this->client = $this->createMock(Client::class);
        $this->client->method('index')->willReturn($this->index);
        $this->eventDispatcher = $this->createMock(EventDispatcherInterface::class);
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(ProductSearchServiceInterface::class, $this->createService());
    }

    public function testSearchDispatchesBeforeEventWithCriteria(): void
    {
        $this->stubSearchResult([]);

        $criteria = $this->createCriteria('shoes');

        $this->eventDispatcher->expects($this->atLeastOnce())
            ->method('dispatch')
            ->with($this->callback(
                fn($event) => $event instanceof BeforeProductSearchEvent
                    && $event->getCriteria() === $criteria
            ));

        $this->createService()->search($criteria);
    }

    public function testSearchDispatchesAfterEventWithResult(): void
    {
        $this->stubSearchResult([['id' => 'abc']], 1);

        $criteria = $this->createCriteria('shoes');

        $this->eventDispatcher->expects($this->atLeastOnce())
            ->method('dispatch')
            ->with($this->callback(
                fn($event) => $event instanceof AfterProductSearchEvent
                    && $event->getCriteria() === $criteria
                    && $event->getResult()->getTotal() === 1
            ));

        $this->createService()->search($criteria);
    }

    public function testSearchReturnsProductIdsFromHits(): void
    {
        $this->stubSearchResult([['id' => 'abc'], ['id' => 'def']], 2);

        $result = $this->createService()->search($this->createCriteria('shoes'));

        $this->assertSame(2, $result->getTotal());
        $this->assertSame(['abc', 'def'], array_map('strval', $result->getProductIds()));
    }

    public function testSearchPassesCorrectPaginationToMeilisearch(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => $params['limit'] === 5 && $params['offset'] === 10
                )
            )
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search(
            new ProductSearchCriteria(new Pagination(5, 10), SearchTerm::empty())
        );
    }

    public function testSearchAlwaysPassesActiveAndIssearchFilters(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => in_array('active = true', $params['filter'])
                        && in_array('issearch = true', $params['filter'])
                )
            )
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search($this->createCriteria('test'));
    }

    public function testSearchPassesCategoryFilter(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => in_array('category_ids = "cat_1"', $params['filter'])
                )
            )
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search(
            $this->createCriteria('test', [new EqualsFilter('oxcatnid', 'cat_1')])
        );
    }

    public function testSearchPassesVendorFilter(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => in_array('vendor_id = "vend_1"', $params['filter'])
                )
            )
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search(
            $this->createCriteria('test', [new EqualsFilter('oxvendorid', 'vend_1')])
        );
    }

    public function testSearchPassesManufacturerFilter(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => in_array('manufacturer_id = "manuf_1"', $params['filter'])
                )
            )
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search(
            $this->createCriteria('test', [new EqualsFilter('oxmanufacturerid', 'manuf_1')])
        );
    }

    public function testSearchPassesSortingToMeilisearch(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => $params['sort'] === ['price:asc', 'oxtitle:desc']
                )
            )
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search(
            $this->createCriteria('test', [], [
                new Sorting('price', SortDirection::Asc),
                new Sorting('oxtitle', SortDirection::Desc),
            ])
        );
    }

    public function testSearchPassesHybridConfigWithOllamaEmbedder(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => $params['hybrid'] === [
                        'embedder'      => 'ollama',
                        'semanticRatio' => 0.5,
                    ]
                )
            )
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search($this->createCriteria('test'));
    }

    public function testSearchUsesEmptyStringForEmptyTerm(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with('', $this->anything())
            ->willReturn($this->createSearchResult([]));

        $this->createService()->search(
            new ProductSearchCriteria(Pagination::fromPage(1, 10), SearchTerm::empty())
        );
    }

    public function testSearchDoesNotPassHybridParamsWhenOllamaIsDisabled(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => !array_key_exists('hybrid', $params)
                )
            )
            ->willReturn($this->createSearchResult([]));

        (new MeilisearchProductSearchService($this->client, $this->eventDispatcher, false))
            ->search($this->createCriteria('test'));
    }

    public function testSearchPassesHybridParamsWhenOllamaIsEnabled(): void
    {
        $this->stubSearchResult([]);

        $this->index->expects($this->once())
            ->method('search')
            ->with(
                $this->anything(),
                $this->callback(
                    fn(array $params) => isset($params['hybrid']['embedder'])
                        && $params['hybrid']['embedder'] === 'ollama'
                )
            )
            ->willReturn($this->createSearchResult([]));

        (new MeilisearchProductSearchService($this->client, $this->eventDispatcher, true))
            ->search($this->createCriteria('test'));
    }

    public function testSearchReturnsEmptyResultWhenIndexDoesNotExist(): void
    {
        $this->index->method('search')->willThrowException(new ApiException('Index not found', 404));

        $result = $this->createService()->search($this->createCriteria('shoes'));

        $this->assertSame(0, $result->getTotal());
        $this->assertSame([], $result->getProductIds());
    }

    public function testSearchQueriesIndexForCorrectLanguage(): void
    {
        $lang = $this->createMock(Language::class);
        $lang->method('getBaseLanguage')->willReturn(2);
        Registry::set(Language::class, $lang);

        $index = $this->createMock(Indexes::class);
        $index->method('search')->willReturn($this->createSearchResult([]));

        $client = $this->createMock(Client::class);
        $client->expects($this->once())
            ->method('index')
            ->with('products_2')
            ->willReturn($index);

        $service = new MeilisearchProductSearchService($client, $this->eventDispatcher, true);
        $service->search(
            new ProductSearchCriteria(Pagination::fromPage(1, 10), new SearchTerm('test'))
        );
    }

    private function createService(): MeilisearchProductSearchService
    {
        return new MeilisearchProductSearchService($this->client, $this->eventDispatcher, true);
    }

    private function createCriteria(
        string $term = '',
        array $filters = [],
        array $sorting = []
    ): ProductSearchCriteria {
        return new ProductSearchCriteria(
            Pagination::fromPage(1, 10),
            $term === '' ? SearchTerm::empty() : new SearchTerm($term),
            $filters,
            $sorting,
        );
    }

    private function stubSearchResult(array $hits, int $total = 0): void
    {
        $this->index->method('search')->willReturn($this->createSearchResult($hits, $total));
    }

    private function createSearchResult(array $hits, int $total = 0): SearchResult
    {
        $result = $this->createMock(SearchResult::class);
        $result->method('getHits')->willReturn($hits);
        $result->method('getTotalHits')->willReturn($total);
        return $result;
    }
}
