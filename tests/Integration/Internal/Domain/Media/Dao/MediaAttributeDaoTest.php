<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Domain\Media\Dao;

use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaAttributeDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaPath;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaType;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\DatabaseTrait;
use PHPUnit\Framework\TestCase;

final class MediaAttributeDaoTest extends TestCase
{
    use DatabaseTrait;
    use ContainerTrait;

    private MediaAttributeDaoInterface $dao;
    private MediaDaoInterface $mediaDao;

    public function setUp(): void
    {
        parent::setUp();
        $this->beginTransaction($this->get(ConnectionFactoryInterface::class)->create());
        $this->dao = $this->get(MediaAttributeDaoInterface::class);
        $this->mediaDao = $this->get(MediaDaoInterface::class);
    }

    public function tearDown(): void
    {
        $this->rollBackTransaction($this->get(ConnectionFactoryInterface::class)->create());
        parent::tearDown();
    }

    public function testSaveAndGet(): void
    {
        $mediaId = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'some alt text'));

        $result = $this->dao->getByMediaAndLocale($mediaId, 'de_DE', 1);

        $this->assertTrue($result->has('alt'));
        $this->assertSame('some alt text', $result->get('alt'));
    }

    public function testSaveUpdatesExistingEntry(): void
    {
        $mediaId = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'original'));

        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'updated value'));

        $result = $this->dao->getByMediaAndLocale($mediaId, 'de_DE', 1);
        $this->assertSame('updated value', $result->get('alt'));
    }

    public function testGetReturnsAllAttributesForMedia(): void
    {
        $mediaId = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'alt value'));
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'title', 'title value'));

        $result = $this->dao->getByMediaAndLocale($mediaId, 'de_DE', 1);

        $this->assertTrue($result->has('alt'));
        $this->assertTrue($result->has('title'));
        $this->assertSame('alt value', $result->get('alt'));
        $this->assertSame('title value', $result->get('title'));
    }

    public function testGetReturnsEmptyAttributesWhenNoneExist(): void
    {
        $result = $this->dao->getByMediaAndLocale($this->createMedia(), 'de_DE', 1);

        $this->assertFalse($result->has('alt'));
    }

    public function testGetIgnoresOtherLocales(): void
    {
        $mediaId = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'german'));
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'en_GB', 1, 'alt', 'english'));

        $result = $this->dao->getByMediaAndLocale($mediaId, 'de_DE', 1);

        $this->assertSame('german', $result->get('alt'));
    }

    public function testGetIgnoresOtherShops(): void
    {
        $mediaId = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'shop 1'));
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 2, 'alt', 'shop 2'));

        $result = $this->dao->getByMediaAndLocale($mediaId, 'de_DE', 1);

        $this->assertSame('shop 1', $result->get('alt'));
    }

    public function testGetByMediaIdsReturnsAttributesGroupedByMediaId(): void
    {
        $mediaId1 = $this->createMedia();
        $mediaId2 = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId1, 'de_DE', 1, 'alt', 'alt 1'));
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId1, 'de_DE', 1, 'title', 'title 1'));
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId2, 'de_DE', 1, 'alt', 'alt 2'));

        $result = $this->dao->getByMediaIdsAndLocale([$mediaId1, $mediaId2], 'de_DE', 1);

        $this->assertSame('alt 1', $result[(string) $mediaId1]->get('alt'));
        $this->assertSame('title 1', $result[(string) $mediaId1]->get('title'));
        $this->assertSame('alt 2', $result[(string) $mediaId2]->get('alt'));
    }

    public function testGetByMediaIdsReturnsEmptyForNoMediaIds(): void
    {
        $this->assertSame([], $this->dao->getByMediaIdsAndLocale([], 'de_DE', 1));
    }

    public function testDelete(): void
    {
        $mediaId = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'some alt text'));

        $this->dao->delete($mediaId, 'alt', 'de_DE', 1);

        $this->assertFalse($this->dao->getByMediaAndLocale($mediaId, 'de_DE', 1)->has('alt'));
    }

    public function testDeleteAllForMedia(): void
    {
        $mediaId = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'de_DE', 1, 'alt', 'german'));
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId, 'en_GB', 1, 'alt', 'english'));

        $this->dao->deleteAllForMedia($mediaId);

        $this->assertFalse($this->dao->getByMediaAndLocale($mediaId, 'de_DE', 1)->has('alt'));
        $this->assertFalse($this->dao->getByMediaAndLocale($mediaId, 'en_GB', 1)->has('alt'));
    }

    public function testDeleteAllForMediaDoesNotAffectOtherMedia(): void
    {
        $mediaId1 = $this->createMedia();
        $mediaId2 = $this->createMedia();
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId1, 'de_DE', 1, 'alt', 'to delete'));
        $this->dao->upsert(new MediaAttribute(Id::generate(), $mediaId2, 'de_DE', 1, 'alt', 'to keep'));

        $this->dao->deleteAllForMedia($mediaId1);

        $this->assertSame('to keep', $this->dao->getByMediaAndLocale($mediaId2, 'de_DE', 1)->get('alt'));
    }

    private function createMedia(): Id
    {
        $mediaId = Id::generate();
        $this->mediaDao->add(new Media($mediaId, new MediaPath('media/test.jpg'), new MediaType('image/jpeg')));
        return $mediaId;
    }
}
