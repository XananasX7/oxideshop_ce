<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Locale\Service\ActiveLocaleProviderInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaAttributeDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaPath;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaType;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Service\MediaAttributeReaderServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\DatabaseTrait;
use PHPUnit\Framework\TestCase;

final class MediaAttributeReaderServiceTest extends TestCase
{
    use ContainerTrait;
    use DatabaseTrait;

    private MediaAttributeReaderServiceInterface $readerService;
    private MediaAttributeDaoInterface $dao;
    private string $localeCode;
    private int $shopId;
    private Id $mediaId;

    public function setUp(): void
    {
        parent::setUp();
        $this->beginTransaction($this->get(ConnectionFactoryInterface::class)->create());
        $this->readerService = $this->get(MediaAttributeReaderServiceInterface::class);
        $this->dao = $this->get(MediaAttributeDaoInterface::class);
        $this->localeCode = $this->get(ActiveLocaleProviderInterface::class)->getActiveLocale()->getCode();
        $this->shopId = $this->get(ContextInterface::class)->getCurrentShopId();
        $this->mediaId = $this->createMedia();
    }

    public function tearDown(): void
    {
        $this->rollBackTransaction($this->get(ConnectionFactoryInterface::class)->create());
        parent::tearDown();
    }

    public function testGetForMediaReturnsAllAttributes(): void
    {
        $this->dao->save(new MediaAttribute(Id::generate(), $this->mediaId, $this->localeCode, $this->shopId, 'alt', 'alt value'));
        $this->dao->save(new MediaAttribute(Id::generate(), $this->mediaId, $this->localeCode, $this->shopId, 'title', 'title value'));

        $result = $this->readerService->getForMedia($this->mediaId);

        $this->assertTrue($result->has('alt'));
        $this->assertTrue($result->has('title'));
    }

    public function testGetForMediaReturnsEmptyAttributesWhenNoneExist(): void
    {
        $result = $this->readerService->getForMedia($this->mediaId);

        $this->assertFalse($result->has('alt'));
    }

    public function testGetForMediaIdsReturnsAttributesGroupedByMediaId(): void
    {
        $mediaId2 = $this->createMedia();
        $this->dao->save(new MediaAttribute(Id::generate(), $this->mediaId, $this->localeCode, $this->shopId, 'alt', 'first'));
        $this->dao->save(new MediaAttribute(Id::generate(), $mediaId2, $this->localeCode, $this->shopId, 'alt', 'second'));

        $result = $this->readerService->getForMediaIds([$this->mediaId, $mediaId2]);

        $this->assertSame('first', $result[(string) $this->mediaId]->getAlt());
        $this->assertSame('second', $result[(string) $mediaId2]->getAlt());
    }

    public function testGetForMediaIdsReturnsEmptyForNoMediaIds(): void
    {
        $this->assertSame([], $this->readerService->getForMediaIds([]));
    }

    private function createMedia(): Id
    {
        $mediaId = Id::generate();
        $this->get(MediaDaoInterface::class)->add(
            new Media($mediaId, new MediaPath('media/test.jpg'), new MediaType('image/jpeg'))
        );
        return $mediaId;
    }
}
