<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;

interface MediaAttributeReaderServiceInterface
{
    public function getForMedia(Id $mediaId): MediaAttributes;

    /**
     * @param Id[] $mediaIds
     * @return array<string, MediaAttributes>
     */
    public function getForMediaIds(array $mediaIds): array;
}
