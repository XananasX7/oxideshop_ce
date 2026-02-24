<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Domain\Product\Search\Indexer;

use OxidEsales\Eshop\Application\Model\Article;
use OxidEsales\Eshop\Application\Model\Object2Category;
use OxidEsales\Eshop\Core\Registry;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductDocumentDao;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ProductDocumentDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;

final class ProductDocumentDaoTest extends IntegrationTestCase
{
    private ProductDocumentDao $dao;
    private int $languageId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dao = new ProductDocumentDao(
            $this->get(QueryBuilderFactoryInterface::class),
            $this->get(ShopAdapterInterface::class),
            $this->get(ContextInterface::class),
        );

        $this->languageId = Registry::getLang()->getBaseLanguage();
    }

    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(ProductDocumentDaoInterface::class, $this->dao);
    }

    public function testReturnsNullForNonExistentProduct(): void
    {
        $result = $this->dao->find('non_existent_product', $this->languageId);

        $this->assertNull($result);
    }

    public function testReturnsDocumentWithCorrectFieldsForExistingProduct(): void
    {
        $this->createProduct('_test_doc_1', 'Test Product', 9.99);

        $document = $this->dao->find('_test_doc_1', $this->languageId);

        $this->assertNotNull($document);
        $this->assertSame('_test_doc_1', $document->id);
        $this->assertSame('Test Product', $document->title);
        $this->assertSame(9.99, $document->price);
        $this->assertTrue($document->active);
        $this->assertTrue($document->isSearch);
        $this->assertIsArray($document->categoryIds);
    }

    public function testIncludesCategoryIds(): void
    {
        $this->createProduct('_test_doc_cat', 'Categorised Product');
        $this->assignProductToCategory('_test_doc_cat', '_test_cat_1');
        $this->assignProductToCategory('_test_doc_cat', '_test_cat_2');

        $document = $this->dao->find('_test_doc_cat', $this->languageId);

        $this->assertNotNull($document);
        $this->assertEqualsCanonicalizing(['_test_cat_1', '_test_cat_2'], $document->categoryIds);
    }

    public function testStripsHtmlTagsFromLongDescription(): void
    {
        $this->createProduct('_test_doc_html', 'Html Product', 10.0, '<p>Some <b>rich</b> description</p>');

        $document = $this->dao->find('_test_doc_html', $this->languageId);

        $this->assertNotNull($document);
        $this->assertSame('Some rich description', $document->longDesc);
    }

    public function testReturnsNullForVariantProduct(): void
    {
        $this->createProduct('_test_parent', 'Parent Product');
        $this->createProduct('_test_variant', 'Variant', 10.0, '', '_test_parent');

        $result = $this->dao->find('_test_variant', $this->languageId);

        $this->assertNull($result);
    }

    public function testDocumentContainsVendorId(): void
    {
        $this->createProduct('_test_doc_vend', 'Vendor Product', 10.0, '', '', 'vendor_abc');

        $document = $this->dao->find('_test_doc_vend', $this->languageId);

        $this->assertNotNull($document);
        $this->assertSame('vendor_abc', $document->vendorId);
    }

    public function testDocumentContainsManufacturerId(): void
    {
        $this->createProduct('_test_doc_manuf', 'Manuf Product', 10.0, '', '', '', 'manuf_xyz');

        $document = $this->dao->find('_test_doc_manuf', $this->languageId);

        $this->assertNotNull($document);
        $this->assertSame('manuf_xyz', $document->manufacturerId);
    }

    private function createProduct(
        string $id,
        string $title,
        float $price = 10.0,
        string $longDesc = '',
        string $parentId = '',
        string $vendorId = '',
        string $manufacturerId = '',
    ): void {
        $product = oxNew(Article::class);
        $product->setId($id);
        $product->assign([
            'oxtitle'          => $title,
            'oxprice'          => $price,
            'oxissearch'       => 1,
            'oxparentid'       => $parentId,
            'oxvendorid'       => $vendorId,
            'oxmanufacturerid' => $manufacturerId,
            'oxactive'         => 1,
            'oxhidden'         => 0,
            'oxstock'          => 10,
            'oxstockflag'      => 1,
            'oxshopid'         => 1,
            'oxlowstockactive' => 0,
        ]);
        $product->save();

        if ($longDesc !== '') {
            $product->setArticleLongDesc($longDesc);
            $product->save();
        }
    }

    private function assignProductToCategory(string $productId, string $categoryId): void
    {
        $relation = oxNew(Object2Category::class);
        $relation->assign([
            'oxobjectid' => $productId,
            'oxcatnid'   => $categoryId,
        ]);
        $relation->save();
    }
}
