<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Legacy\Application\Controller;

use OxidEsales\EshopCommunity\Application\Controller\SearchController;
use OxidEsales\EshopCommunity\Application\Model\Article;
use OxidEsales\EshopCommunity\Core\Field;
use OxidEsales\EshopCommunity\Core\Registry;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchCriteria;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchResult;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\ProductSearchServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Search\SortDirection;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use Psr\Log\LoggerInterface;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;

final class SearchControllerTest extends IntegrationTestCase
{
    use ContainerTrait;

    private string $productTitle1 = '1000';

    private string $productid1 = 'seacharticle1000';

    private string $productTitle2 = '1001';

    private string $productid2 = 'seacharticle1001';

    public function setUp(): void
    {
        parent::setUp();

        $product1 = oxNew(Article::class);
        $product1->setId($this->productid1);
        $product1->oxarticles__oxtitle = new Field($this->productTitle1);
        $product1->oxarticles__oxsearchkeys = new Field($this->productTitle1);
        $product1->save();

        $product2 = oxNew(Article::class);
        $product2->setId($this->productid2);
        $product2->oxarticles__oxtitle = new Field($this->productTitle2);
        $product2->oxarticles__oxsearchkeys = new Field($this->productTitle2);
        $product2->save();
    }

    public function testEmptySearchSetsEmptySearchFlag(): void
    {
        $controller = oxNew(SearchController::class);
        $controller->init();

        $this->assertTrue($controller->isEmptySearch());
        $this->assertNull($controller->getArticleList());
    }

    #[RunInSeparateProcess]
    public function testProductSearchCriteriaContainsFiltersAndSorting(): void
    {
        $capturedCriteria = null;
        $mock = $this->createMock(ProductSearchServiceInterface::class);
        $mock->expects($this->once())
            ->method('search')
            ->willReturnCallback(function (ProductSearchCriteria $criteria) use (&$capturedCriteria) {
                $capturedCriteria = $criteria;
                return new ProductSearchResult([], 0);
            });

        $this->createContainer();
        $this->container->setParameter('oxid_esales.product_search_enabled', true);
        $this->replaceService(ProductSearchServiceInterface::class, $mock);
        $this->replaceContainerInstance();

        Registry::getConfig()->setConfigParam('aSortCols', ['oxtitle']);
        $this->setRequestParameter('searchparam', 'test');
        $this->setRequestParameter('searchcnid', 'cat1');
        $this->setRequestParameter('searchvendor', 'vendor1');
        $this->setRequestParameter('searchmanufacturer', 'man1');
        $this->setRequestParameter('listorderby', 'oxtitle');
        $this->setRequestParameter('listorder', 'asc');

        $controller = oxNew(SearchController::class);
        $controller->init();

        $this->assertNotNull($capturedCriteria);

        $filters = $capturedCriteria->getFilters();
        $this->assertCount(3, $filters);
        $this->assertSame('oxcatnid', $filters[0]->getField());
        $this->assertSame(['cat1'], $filters[0]->getValues());
        $this->assertSame('oxvendorid', $filters[1]->getField());
        $this->assertSame(['vendor1'], $filters[1]->getValues());
        $this->assertSame('oxmanufacturerid', $filters[2]->getField());
        $this->assertSame(['man1'], $filters[2]->getValues());

        $sorting = $capturedCriteria->getSorting();
        $this->assertCount(1, $sorting);
        $this->assertSame('oxtitle', $sorting[0]->getField());
        $this->assertSame(SortDirection::Asc, $sorting[0]->getDirection());
    }

    #[RunInSeparateProcess]
    public function testWhenProductSearchEnabledButServiceNotRegisteredFallsBackToLegacySearch(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with('Product search service is not registered, falling back to legacy search.');

        $this->createContainer();
        $this->container->setParameter('oxid_esales.product_search_enabled', true);
        $this->replaceService(LoggerInterface::class, $logger);
        $this->replaceContainerInstance();

        $this->setRequestParameter('searchparam', $this->productTitle1);

        $controller = oxNew(SearchController::class);
        $controller->init();

        $articleList = $controller->getArticleList();
        $this->assertSame(1, $articleList->count());
        $this->assertSame($this->productid1, $articleList->current()->getId());
    }

    public function testSearchAnd(): void
    {
        Registry::getConfig()->setConfigParam('blSearchUseAND', true);

        $this->setRequestParameter('searchparam', $this->productTitle1 . ' ' . $this->productTitle2);

        $searchController = oxNew(SearchController::class);
        $searchController->init();

        $this->assertEquals(0, ($searchController->getArticleList())->count());

        $this->setRequestParameter('searchparam', $this->productTitle1);
        $searchController->init();

        $articleList = $searchController->getArticleList();

        $this->assertEquals(1, ($searchController->getArticleList())->count());
        $this->assertEquals($this->productid1, $articleList->current()->getId());
    }

    public function testSearchOr(): void
    {
        Registry::getConfig()->setConfigParam('blSearchUseAND', false);

        $this->setRequestParameter('searchparam', $this->productTitle1 . ' ' . $this->productTitle2);

        $searchController = oxNew(SearchController::class);
        $searchController->init();

        $articleList = $searchController->getArticleList();
        $this->assertEquals(2, $articleList->count());

        $articleArray = $articleList->getArray();

        $this->assertTrue(array_key_exists($this->productid1, $articleArray));
        $this->assertTrue(array_key_exists($this->productid2, $articleArray));
    }

    private function setRequestParameter(string $key, string $value): void
    {
        $_POST[$key] = $value;
    }
}
