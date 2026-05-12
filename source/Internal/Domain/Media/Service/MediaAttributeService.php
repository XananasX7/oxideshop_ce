<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaAttributeDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;

readonly class MediaAttributeService implements MediaAttributeServiceInterface
{
    public function __construct(
        private MediaAttributeDaoInterface $attributeDao,
        private ContextInterface $context,
    ) {
    }

    public function getAttributes(Media $media, string $localeCode): MediaAttributes
    {
        return $this->attributeDao->getAttributes(
            $media->getId(),
            $localeCode,
            $this->context->getCurrentShopId()
        );
    }

    public function upsert(MediaAttribute $attribute): void
    {
        $this->attributeDao->upsert($attribute);
    }

    public function deleteAttributeByName(string $name, Media $media, string $localeCode): void
    {
        $this->attributeDao->deleteAttributeByName(
            $name,
            $media->getId(),
            $localeCode,
            $this->context->getCurrentShopId()
        );
    }

    public function deleteAllAttributesForMedia(Media $media): void
    {
        $this->attributeDao->deleteAllAttributesForMedia($media->getId());
    }
}
