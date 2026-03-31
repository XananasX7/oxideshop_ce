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
        $this->dao->upsert(
            new MediaAttribute(
                Id::generate(),
                $this->media->getId(),
                $this->locale->getCode(),
                $this->shopId,
                'alt',
                'alt value'
            )
        );
        $this->dao->upsert(
            new MediaAttribute(
                Id::generate(),
                $this->media->getId(),
                $this->locale->getCode(),
                $this->shopId,
                'title',
                'title value'
            )
        );

        $result = $this->service->get($this->media, $this->locale);

        $this->assertTrue($result->has('alt'));
        $this->assertTrue($result->has('title'));
    }

    public function testGetReturnsEmptyAttributesWhenNoneExist(): void
    {
        $result = $this->service->get($this->media, $this->locale);

        $this->assertFalse($result->has('alt'));
    }

    public function testGetListReturnsAttributesGroupedByMediaId(): void
    {
        $media2 = $this->createMedia();
        $this->dao->upsert(
            new MediaAttribute(
                Id::generate(),
                $this->media->getId(),
                $this->locale->getCode(),
                $this->shopId,
                'alt',
                'first'
            )
        );
        $this->dao->upsert(
            new MediaAttribute(
                Id::generate(),
                $media2->getId(),
                $this->locale->getCode(),
                $this->shopId,
                'alt',
                'second'
            )
        );

        $result = $this->service->getList([$this->media, $media2], $this->locale);

        $this->assertSame('first', $result[(string) $this->media->getId()]->getAlt());
        $this->assertSame('second', $result[(string) $media2->getId()]->getAlt());
    }

    public function testGetListReturnsEmptyForNoMedia(): void
    {
        $this->assertSame([], $this->service->getList([], $this->locale));
    }

    public function testSet(): void
    {
        $this->service->set($this->media, $this->locale, 'alt', 'some alt text');

        $this->assertSame(
            'some alt text',
            $this->dao->getByMediaAndLocale($this->media->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    public function testSetWithGenericName(): void
    {
        $this->service->set($this->media, $this->locale, 'title', 'some title');

        $media = $this->dao->getByMediaAndLocale($this->media->getId(), $this->locale->getCode(), $this->shopId);

        $this->assertSame('some title', $media->get('title'));
    }

    public function testSetUpdatesExistingValue(): void
    {
        $this->service->set($this->media, $this->locale, 'alt', 'original');
        $this->service->set($this->media, $this->locale, 'alt', 'updated');

        $this->assertSame(
            'updated',
            $this->dao->getByMediaAndLocale($this->media->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    public function testSetWithEmptyValueRemovesAttribute(): void
    {
        $this->service->set($this->media, $this->locale, 'alt', 'some alt text');

        $this->service->set($this->media, $this->locale, 'alt', '');

        $this->assertFalse(
            $this->dao->getByMediaAndLocale($this->media->getId(), $this->locale->getCode(), $this->shopId)->has('alt')
        );
    }

    public function testSetTrimsValue(): void
    {
        $this->service->set($this->media, $this->locale, 'alt', '  trimmed  ');

        $this->assertSame(
            'trimmed',
            $this->dao->getByMediaAndLocale($this->media->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    public function testSetWithWhitespaceOnlyRemovesAttribute(): void
    {
        $this->service->set($this->media, $this->locale, 'alt', 'some alt text');

        $this->service->set($this->media, $this->locale, 'alt', '   ');

        $this->assertFalse(
            $this->dao->getByMediaAndLocale($this->media->getId(), $this->locale->getCode(), $this->shopId)->has('alt')
        );
    }

    public function testRemove(): void
    {
        $deLocale = new Locale('de_DE', 'German', 'de_DE');
        $enLocale = new Locale('en_GB', 'English', 'en_GB');

        $this->service->set($this->media, $deLocale, 'alt', 'german');
        $this->service->set($this->media, $enLocale, 'alt', 'english');

        $this->service->remove($this->media);

        $this->assertFalse($this->dao->getByMediaAndLocale($this->media->getId(), 'de_DE', $this->shopId)->has('alt'));
        $this->assertFalse($this->dao->getByMediaAndLocale($this->media->getId(), 'en_GB', $this->shopId)->has('alt'));
    }

    public function testRemoveDoesNotAffectOtherMedia(): void
    {
        $media2 = $this->createMedia();
        $this->service->set($this->media, $this->locale, 'alt', 'to delete');
        $this->service->set($media2, $this->locale, 'alt', 'to keep');

        $this->service->remove($this->media);

        $this->assertSame(
            'to keep',
            $this->dao->getByMediaAndLocale($media2->getId(), $this->locale->getCode(), $this->shopId)->getAlt()
        );
    }

    private function createMedia(): Media
    {
        $media = new Media(Id::generate(), new MediaPath('media/test.jpg'), new MediaType('image/jpeg'));
        $this->get(MediaDaoInterface::class)->add($media);
        return $media;
    }
}
