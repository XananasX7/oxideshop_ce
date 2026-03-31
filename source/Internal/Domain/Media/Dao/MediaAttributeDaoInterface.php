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
    public function getByMediaAndLocale(Id $mediaId, string $localeCode, int $shopId): MediaAttributes;

    /**
     * @param Id[] $mediaIds
     * @return array<string, MediaAttributes>
     */
    public function getByMediaIdsAndLocale(array $mediaIds, string $localeCode, int $shopId): array;

    public function upsert(MediaAttribute $attribute): void;

    public function delete(Id $mediaId, string $name, string $localeCode, int $shopId): void;

    public function deleteAllForMedia(Id $mediaId): void;
}
