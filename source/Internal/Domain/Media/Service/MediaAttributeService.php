<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Locale\DataObject\Locale;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaAttributeDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;

readonly class MediaAttributeService implements MediaAttributeServiceInterface
{
    public function __construct(
        private MediaAttributeDaoInterface $attributeDao,
        private ContextInterface $context,
    ) {
    }

    public function get(Media $media, Locale $locale): MediaAttributes
    {
        return $this->attributeDao->getByMediaAndLocale(
            $media->getId(),
            $locale->getCode(),
            $this->context->getCurrentShopId()
        );
    }

    public function getList(array $mediaList, Locale $locale): array
    {
        $mediaIds = array_map(fn(Media $media) => $media->getId(), $mediaList);

        return $this->attributeDao->getByMediaIdsAndLocale(
            $mediaIds,
            $locale->getCode(),
            $this->context->getCurrentShopId()
        );
    }

    public function set(Media $media, Locale $locale, string $name, string $value): void
    {
        $value = trim($value);

        if ($value === '') {
            $this->deleteAttribute($media, $locale, $name);
            return;
        }

        $this->attributeDao->upsert(
            new MediaAttribute(
                Id::generate(),
                $media->getId(),
                $locale->getCode(),
                $this->context->getCurrentShopId(),
                $name,
                $value
            )
        );
    }

    public function remove(Media $media): void
    {
        $this->attributeDao->deleteAllForMedia($media->getId());
    }

    private function deleteAttribute(Media $media, Locale $locale, string $name): void
    {
        $this->attributeDao->delete($media->getId(), $name, $locale->getCode(), $this->context->getCurrentShopId());
    }
}
