<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject;

readonly class ProductMediaViewSet
{
    /**
     * @param array<string, ProductMediaView> $detailImages
     */
    public function __construct(
        private ProductMediaView $icon,
        private ProductMediaView $thumbnail,
        private array $detailImages,
    ) {
    }

    public function getIcon(): ProductMediaView
    {
        return $this->icon;
    }

    public function getThumbnail(): ProductMediaView
    {
        return $this->thumbnail;
    }

    /** @return array<string, ProductMediaView> */
    public function getDetailImages(): array
    {
        return $this->detailImages;
    }
}
