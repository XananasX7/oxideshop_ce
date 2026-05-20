<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Twig;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject\ProductMediaView;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class MediaTwigExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('image_alt', $this->imageAlt(...)),
        ];
    }

    public function imageAlt(ProductMediaView $media, string $fallback = ''): string
    {
        $attributes = $media->getAttributes();
        if ($attributes->has('alt') && $attributes->getAlt() !== '') {
            return $attributes->getAlt();
        }
        return trim(strip_tags($fallback));
    }
}
