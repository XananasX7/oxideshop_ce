<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Media\Factory;

use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaPath;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaType;
use OxidEsales\EshopCommunity\Internal\Domain\Media\MediaUrlGeneratorInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject\ProductMediaView;
use OxidEsales\EshopCommunity\Internal\Framework\Config\Dao\ShopConfigurationSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Dao\EntryDoesNotExistDaoException;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Framework\Theme\Config\Dao\ThemeSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Adapter\ShopAdapterInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use Symfony\Component\Filesystem\Path;

readonly class ProductMediaViewFactory implements ProductMediaViewFactoryInterface
{
    public function __construct(
        private MediaUrlGeneratorInterface $mediaUrlGenerator,
        private ShopConfigurationSettingDaoInterface $shopConfigurationSettingDao,
        private ThemeSettingDaoInterface $themeSettingDao,
        private ShopAdapterInterface $shopAdapter,
        private ContextInterface $context,
    ) {
    }

    public function createForMedia(Media $media, MediaAttributes $attributes): ProductMediaView
    {
        return new ProductMediaView(
            detailUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sDetailImageSize')
            ),
            iconUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sIconsize')
            ),
            zoomUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sZoomImageSize')
            ),
            thumbnailUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sThumbnailsize')
            ),
            attributes: $attributes,
        );
    }

    public function createFallback(): ProductMediaView
    {
        $fallbackFilename = $this->getFallbackFilename();
        $mimeType = str_ends_with($fallbackFilename, '.webp') ? 'image/webp' : 'image/jpeg';

        $media = new Media(
            Id::generate(),
            new MediaPath(Path::join('out', 'pictures', 'media', $fallbackFilename)),
            new MediaType($mimeType)
        );

        return new ProductMediaView(
            detailUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sDetailImageSize')
            ),
            iconUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sIconsize')
            ),
            zoomUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sZoomImageSize')
            ),
            thumbnailUrl: $this->mediaUrlGenerator->generateSizedImageUrl(
                $media,
                $this->getConfiguredSize('sThumbnailsize')
            ),
            attributes: new MediaAttributes(),
            isFallback: true,
        );
    }

    private function getFallbackFilename(): string
    {
        $convertToWebP = $this->shopConfigurationSettingDao->get(
            'blConvertImagesToWebP',
            $this->context->getCurrentShopId()
        );

        return $convertToWebP->getValue() ? 'nopic.webp' : 'nopic.jpg';
    }

    private function getConfiguredSize(string $sizeConfigKey): string
    {
        try {
            $setting = $this->themeSettingDao->get(
                $sizeConfigKey,
                $this->context->getCurrentShopId(),
                $this->shopAdapter->getActiveThemeId()
            );
        } catch (EntryDoesNotExistDaoException) {
            $setting = $this->shopConfigurationSettingDao->get(
                $sizeConfigKey,
                $this->context->getCurrentShopId()
            );
        }

        return (string) $setting->getValue();
    }
}
