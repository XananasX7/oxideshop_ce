<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Service;

use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;

interface MediaAttributeWriterServiceInterface
{
    public function set(Id $mediaId, string $localeCode, string $name, string $value): void;

    public function remove(Id $mediaId, string $localeCode, string $name): void;

    public function removeAllForMedia(Id $mediaId): void;
}
