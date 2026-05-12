<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Dao;

use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;

interface MediaAttributeDaoInterface
{
    public function getAttributes(Id $mediaId, string $localeCode, int $shopId): MediaAttributes;

    public function upsert(MediaAttribute $attribute): void;

    public function deleteAttributeByName(string $name, Id $mediaId, string $localeCode, int $shopId): void;

    public function deleteAllAttributesForMedia(Id $mediaId): void;
}
