<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Locale\DataObject\Locale;
use OxidEsales\EshopCommunity\Internal\Domain\Locale\Service\ActiveLocaleProviderInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaAttributeDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaPath;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaType;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Service\MediaAttributeServiceInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\ContainerTrait;
use OxidEsales\EshopCommunity\Tests\DatabaseTrait;
use PHPUnit\Framework\TestCase;

final class MediaAttributeServiceTest extends TestCase
{
    use ContainerTrait;
    use DatabaseTrait;

    private MediaAttributeServiceInterface $service;
    private MediaAttributeDaoInterface $dao;
    private Media $media;
    private Locale $locale;
    private int $shopId;

    public function setUp(): void
    {
        parent::setUp();
        $this->beginTransaction($this->get(ConnectionFactoryInterface::class)->create());
        $this->service = $this->get(MediaAttributeServiceInterface::class);
        $this->dao = $this->get(MediaAttributeDaoInterface::class);
        $this->locale = $this->get(ActiveLocaleProviderInterface::class)->getActiveLocale();
        $this->shopId = $this->get(ContextInterface::class)->getCurrentShopId();
        $this->media = $this->createMedia();
    }

    public function tearDown(): void
    {
        $this->rollBackTransaction($this->get(ConnectionFactoryInterface::class)->create());
        parent::tearDown();
    }

    public function testGetReturnsAllAttributes(): void
    {
        $this->dao->upsert($this->createAttribute($this->media, $this->locale, 'alt', 'alt value'));
        $this->dao->upsert($this->createAttribute($this->media, $this->locale, 'title', 'title value'));

        $result = $this->service->getAttributes($this->media, $this->locale->getCode());

        $this->assertTrue($result->has('alt'));
        $this->assertTrue($result->has('title'));
    }

    public function testGetReturnsEmptyAttributesWhenNoneExist(): void
    {
        $result = $this->service->getAttributes($this->media, $this->locale->getCode());

        $this->assertFalse($result->has('alt'));
    }

    public function testUpsert(): void
    {
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'alt', 'some alt text'));

        $this->assertSame(
            'some alt text',
            $this->dao->getAttributes($this->media->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    public function testUpsertWithGenericName(): void
    {
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'title', 'some title'));

        $media = $this->dao->getAttributes($this->media->getId(), $this->locale->getCode(), $this->shopId);

        $this->assertSame('some title', $media->get('title'));
    }

    public function testUpsertUpdatesExistingValue(): void
    {
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'alt', 'original'));
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'alt', 'updated'));

        $this->assertSame(
            'updated',
            $this->dao->getAttributes($this->media->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    public function testDelete(): void
    {
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'alt', 'some alt text'));

        $this->service->deleteAttributeByName('alt', $this->media, $this->locale->getCode());

        $this->assertFalse(
            $this->dao->getAttributes($this->media->getId(), $this->locale->getCode(), $this->shopId)->has('alt')
        );
    }

    public function testUpsertKeepsGivenValue(): void
    {
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'alt', '  stored  '));

        $this->assertSame(
            '  stored  ',
            $this->dao->getAttributes($this->media->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    public function testDeleteDoesNotRemoveOtherAttributes(): void
    {
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'alt', 'some alt text'));
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'title', 'some title'));

        $this->service->deleteAttributeByName('alt', $this->media, $this->locale->getCode());

        $this->assertSame(
            'some title',
            $this->dao->getAttributes($this->media->getId(), $this->locale->getCode(), $this->shopId)->get('title')
        );
    }

    public function testDeleteAllForMedia(): void
    {
        $deLocale = new Locale('de_DE', 'German', 'de_DE');
        $enLocale = new Locale('en_GB', 'English', 'en_GB');

        $this->service->upsert($this->createAttribute($this->media, $deLocale, 'alt', 'german'));
        $this->service->upsert($this->createAttribute($this->media, $enLocale, 'alt', 'english'));

        $this->service->deleteAllAttributesForMedia($this->media);

        $this->assertFalse($this->dao->getAttributes($this->media->getId(), 'de_DE', $this->shopId)->has('alt'));
        $this->assertFalse($this->dao->getAttributes($this->media->getId(), 'en_GB', $this->shopId)->has('alt'));
    }

    public function testDeleteAllForMediaDoesNotAffectOtherMedia(): void
    {
        $media2 = $this->createMedia();
        $this->service->upsert($this->createAttribute($this->media, $this->locale, 'alt', 'to delete'));
        $this->service->upsert($this->createAttribute($media2, $this->locale, 'alt', 'to keep'));

        $this->service->deleteAllAttributesForMedia($this->media);

        $this->assertSame(
            'to keep',
            $this->dao->getAttributes($media2->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    private function createMedia(): Media
    {
        $media = new Media(Id::generate(), new MediaPath('media/test.jpg'), new MediaType('image/jpeg'));
        $this->get(MediaDaoInterface::class)->add($media);
        return $media;
    }

    private function createAttribute(Media $media, Locale $locale, string $name, string $value): MediaAttribute
    {
        return new MediaAttribute(
            Id::generate(),
            $media->getId(),
            $locale->getCode(),
            $this->shopId,
            $name,
            $value
        );
    }
}
