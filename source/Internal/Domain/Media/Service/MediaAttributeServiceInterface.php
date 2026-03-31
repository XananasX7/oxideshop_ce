<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Domain\Locale\DataObject\Locale;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;

interface MediaAttributeServiceInterface
{
    public function get(Media $media, Locale $locale): MediaAttributes;

    /**
     * @param Media[] $mediaList
     * @return array<string, MediaAttributes>
     */
    public function getList(array $mediaList, Locale $locale): array;

    public function set(Media $media, Locale $locale, string $name, string $value): void;

    public function remove(Media $media): void;
}
