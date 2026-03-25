<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Locale\Service\ActiveLocaleProviderInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Dao\MediaAttributeDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;

readonly class MediaAttributeReaderService implements MediaAttributeReaderServiceInterface
{
    public function __construct(
        private MediaAttributeDaoInterface $attributeDao,
        private ContextInterface $context,
        private ActiveLocaleProviderInterface $activeLocaleProvider,
    ) {
    }

    public function getForMedia(Id $mediaId): MediaAttributes
    {
        return $this->attributeDao->get(
            $mediaId,
            $this->getLocaleCode(),
            $this->context->getCurrentShopId()
        );
    }

    public function getForMediaIds(array $mediaIds): array
    {
        return $this->attributeDao->getByMediaIds(
            $mediaIds,
            $this->getLocaleCode(),
            $this->context->getCurrentShopId()
        );
    }

    private function getLocaleCode(): string
    {
        return $this->activeLocaleProvider->getActiveLocale()->getCode();
    }
}
