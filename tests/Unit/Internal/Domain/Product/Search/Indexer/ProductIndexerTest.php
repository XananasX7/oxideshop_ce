<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search\Indexer;

use Doctrine\DBAL\Result;
use Meilisearch\Client;
use Meilisearch\Endpoints\Indexes;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductDocument;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductDocumentDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductIndexer;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductIndexerInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ShopLanguageIdsProvider;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use PHPUnit\Framework\TestCase;

final class ProductIndexerTest extends TestCase
{
    private Client $client;
    private ProductDocumentDaoInterface $documentDao;
    private ShopLanguageIdsProvider $languageIdsProvider;
    private QueryBuilderFactoryInterface $queryBuilderFactory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = $this->createMock(Client::class);
        $this->documentDao = $this->createMock(ProductDocumentDaoInterface::class);
        $this->languageIdsProvider = $this->createMock(ShopLanguageIdsProvider::class);
        $this->queryBuilderFactory = $this->createMock(QueryBuilderFactoryInterface::class);
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(ProductIndexerInterface::class, $this->createIndexer());
    }

    public function testIndexBuildsDocumentForEachLanguage(): void
    {
        $this->languageIdsProvider->method('getLanguageIds')->willReturn([0, 1]);

        $index = $this->createMock(Indexes::class);
        $this->client->method('index')->willReturn($index);
        $index->method('addDocuments')->willReturn([]);

        $this->documentDao->expects($this->exactly(2))
            ->method('find')
            ->willReturnMap([
                ['prod_1', 0, $this->makeDocument('prod_1', 'DE')],
                ['prod_1', 1, $this->makeDocument('prod_1', 'EN')],
            ]);

        $this->createIndexer()->index('prod_1');
    }

    public function testIndexPushesDocumentToCorrectIndexPerLanguage(): void
    {
        $this->languageIdsProvider->method('getLanguageIds')->willReturn([0, 1]);

        $document0 = $this->makeDocument('prod_1', 'DE');
        $document1 = $this->makeDocument('prod_1', 'EN');

        $this->documentDao->method('find')->willReturnMap([
            ['prod_1', 0, $document0],
            ['prod_1', 1, $document1],
        ]);

        $index0 = $this->createMock(Indexes::class);
        $index1 = $this->createMock(Indexes::class);

        $this->client->expects($this->exactly(2))
            ->method('index')
            ->willReturnMap([
                ['products_0', $index0],
                ['products_1', $index1],
            ]);

        $index0->expects($this->once())->method('addDocuments')
            ->with($this->callback(fn(array $docs) => $docs[0]['id'] === 'prod_1' && $docs[0]['title'] === 'DE'), 'id')
            ->willReturn([]);
        $index1->expects($this->once())->method('addDocuments')
            ->with($this->callback(fn(array $docs) => $docs[0]['id'] === 'prod_1' && $docs[0]['title'] === 'EN'), 'id')
            ->willReturn([]);

        $this->createIndexer()->index('prod_1');
    }

    public function testIndexSkipsNullDocuments(): void
    {
        $this->languageIdsProvider->method('getLanguageIds')->willReturn([0, 1]);

        $this->documentDao->method('find')->willReturnMap([
            ['prod_1', 0, null],
            ['prod_1', 1, $this->makeDocument('prod_1', 'EN')],
        ]);

        $index = $this->createMock(Indexes::class);
        $this->client->method('index')->willReturn($index);

        $index->expects($this->once())->method('addDocuments')->willReturn([]);

        $this->createIndexer()->index('prod_1');
    }

    public function testDeleteRemovesDocumentFromAllLanguageIndexes(): void
    {
        $this->languageIdsProvider->method('getLanguageIds')->willReturn([0, 1]);

        $index0 = $this->createMock(Indexes::class);
        $index1 = $this->createMock(Indexes::class);

        $this->client->method('index')->willReturnMap([
            ['products_0', $index0],
            ['products_1', $index1],
        ]);

        $index0->expects($this->once())->method('deleteDocument')->with('prod_1')->willReturn([]);
        $index1->expects($this->once())->method('deleteDocument')->with('prod_1')->willReturn([]);

        $this->createIndexer()->delete('prod_1');
    }

    public function testReindexAllFetchesOnlyParentProductsAndIndexesEach(): void
    {
        $this->languageIdsProvider->method('getLanguageIds')->willReturn([0]);

        $result = $this->createMock(Result::class);
        $result->method('fetchFirstColumn')->willReturn(['prod_a', 'prod_b']);

        $queryBuilder = $this->createMock(\Doctrine\DBAL\Query\QueryBuilder::class);
        $queryBuilder->method('select')->willReturnSelf();
        $queryBuilder->method('from')->willReturnSelf();
        $queryBuilder->method('where')->willReturnSelf();
        $queryBuilder->method('executeQuery')->willReturn($result);

        $this->queryBuilderFactory->method('create')->willReturn($queryBuilder);

        $this->documentDao->method('find')->willReturn($this->makeDocument('prod_a', 'DE'));

        $index = $this->createMock(Indexes::class);
        $this->client->method('index')->willReturn($index);
        $index->method('addDocuments')->willReturn([]);

        $this->documentDao->expects($this->exactly(2))->method('find');

        $this->createIndexer()->reindexAll();
    }

    public function testReindexAllFiltersOutVariantProductsViaQuery(): void
    {
        $this->languageIdsProvider->method('getLanguageIds')->willReturn([0]);

        $result = $this->createMock(Result::class);
        $result->method('fetchFirstColumn')->willReturn([]);

        $queryBuilder = $this->createMock(\Doctrine\DBAL\Query\QueryBuilder::class);
        $queryBuilder->method('select')->willReturnSelf();
        $queryBuilder->method('from')->willReturnSelf();
        $queryBuilder->method('executeQuery')->willReturn($result);

        $queryBuilder->expects($this->once())
            ->method('where')
            ->with("oxparentid = ''")
            ->willReturnSelf();

        $this->queryBuilderFactory->method('create')->willReturn($queryBuilder);

        $this->createIndexer()->reindexAll();
    }

    private function createIndexer(): ProductIndexer
    {
        return new ProductIndexer(
            $this->client,
            $this->documentDao,
            $this->languageIdsProvider,
            $this->queryBuilderFactory,
        );
    }

    private function makeDocument(string $id, string $title): ProductDocument
    {
        return new ProductDocument($id, $title, '', '', 0.0, true, true, '', '', []);
    }
}
