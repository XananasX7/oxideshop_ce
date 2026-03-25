<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaAttributeDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;

readonly class MediaAttributeWriterService implements MediaAttributeWriterServiceInterface
{
    public function __construct(
        private MediaAttributeDaoInterface $attributeDao,
        private ContextInterface $context,
    ) {
    }

    public function set(Id $mediaId, string $localeCode, string $name, string $value): void
    {
        $this->attributeDao->save(
            new MediaAttribute(
                Id::generate(),
                $mediaId,
                $localeCode,
                $this->context->getCurrentShopId(),
                $name,
                $value
            )
        );
    }

    public function remove(Id $mediaId, string $localeCode, string $name): void
    {
        $this->attributeDao->delete($mediaId, $name, $localeCode, $this->context->getCurrentShopId());
    }

    public function removeAllForMedia(Id $mediaId): void
    {
        $this->attributeDao->deleteAllForMedia($mediaId);
    }
}
