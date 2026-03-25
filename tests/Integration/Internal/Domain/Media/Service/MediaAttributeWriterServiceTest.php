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
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaPath;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaType;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Service\MediaAttributeWriterServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\DatabaseTrait;
use PHPUnit\Framework\TestCase;

final class MediaAttributeWriterServiceTest extends TestCase
{
    use ContainerTrait;
    use DatabaseTrait;

    private MediaAttributeWriterServiceInterface $writerService;
    private MediaAttributeDaoInterface $dao;
    private Id $mediaId;
    private string $localeCode;
    private int $shopId;

    public function setUp(): void
    {
        parent::setUp();
        $this->beginTransaction($this->get(ConnectionFactoryInterface::class)->create());
        $this->writerService = $this->get(MediaAttributeWriterServiceInterface::class);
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

    public function testSet(): void
    {
        $this->writerService->set($this->mediaId, $this->localeCode, 'alt', 'some alt text');

        $this->assertSame('some alt text', $this->dao->get($this->mediaId, $this->localeCode, $this->shopId)->getAlt());
    }

    public function testSetWithGenericName(): void
    {
        $this->writerService->set($this->mediaId, $this->localeCode, 'title', 'some title');

        $this->assertSame(
            'some title',
            $this->dao->get($this->mediaId, $this->localeCode, $this->shopId)->get('title')
        );
    }

    public function testSetUpdatesExistingValue(): void
    {
        $this->writerService->set($this->mediaId, $this->localeCode, 'alt', 'original');
        $this->writerService->set($this->mediaId, $this->localeCode, 'alt', 'updated');

        $this->assertSame('updated', $this->dao->get($this->mediaId, $this->localeCode, $this->shopId)->getAlt());
    }

    public function testRemove(): void
    {
        $this->writerService->set($this->mediaId, $this->localeCode, 'alt', 'some alt text');

        $this->writerService->remove($this->mediaId, $this->localeCode, 'alt');

        $this->assertFalse($this->dao->get($this->mediaId, $this->localeCode, $this->shopId)->has('alt'));
    }

    public function testRemoveAllForMedia(): void
    {
        $this->writerService->set($this->mediaId, 'de_DE', 'alt', 'german');
        $this->writerService->set($this->mediaId, 'en_GB', 'alt', 'english');

        $this->writerService->removeAllForMedia($this->mediaId);

        $this->assertFalse($this->dao->get($this->mediaId, 'de_DE', $this->shopId)->has('alt'));
        $this->assertFalse($this->dao->get($this->mediaId, 'en_GB', $this->shopId)->has('alt'));
    }

    public function testRemoveAllForMediaDoesNotAffectOtherMedia(): void
    {
        $mediaId2 = $this->createMedia();
        $this->writerService->set($this->mediaId, $this->localeCode, 'alt', 'to delete');
        $this->writerService->set($mediaId2, $this->localeCode, 'alt', 'to keep');

        $this->writerService->removeAllForMedia($this->mediaId);

        $this->assertSame('to keep', $this->dao->get($mediaId2, $this->localeCode, $this->shopId)->getAlt());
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
