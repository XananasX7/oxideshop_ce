<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Media\Service;

use Doctrine\Common\Collections\ArrayCollection;
use OxidEsales\EshopCommunity\Internal\Domain\Locale\Service\ActiveLocaleProviderInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Service\MediaAttributeServiceInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\Dao\ProductMediaDaoInterface;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject\ProductMedia;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject\ProductMediaRole;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject\ProductMediaView;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject\ProductMediaViewSet;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\Factory\ProductMediaViewFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;

readonly class ProductMediaViewService implements ProductMediaViewServiceInterface
{
    public function __construct(
        private ProductMediaDaoInterface $productMediaDao,
        private MediaAttributeServiceInterface $attributeService,
        private ActiveLocaleProviderInterface $activeLocaleProvider,
        private ProductMediaViewFactoryInterface $viewFactory,
    ) {
    }

    public function getByRole(Id $productId, ProductMediaRole $role): ProductMediaView
    {
        $productMedia = $this->getMediaWithFallback($productId, $role);

        if (!$productMedia) {
            return $this->viewFactory->createFallback();
        }

        return $this->createViewWithResolvedAttributes($productMedia);
    }

    public function getByPosition(Id $productId, int $position): ProductMediaView
    {
        $productMedia = $this->productMediaDao->getActiveByPosition($productId, $position);

        if (!$productMedia) {
            return $this->viewFactory->createFallback();
        }

        return $this->createViewWithResolvedAttributes($productMedia);
    }

    /** @return array<string, ProductMediaView> */
    public function getAllByRole(Id $productId, ProductMediaRole $role): array
    {
        $productMediaCollection = $this->productMediaDao->getAllActiveByRole($productId, $role);
        if ($productMediaCollection->isEmpty()) {
            return [];
        }

        $resolvedAttributes = $this->resolveAttributesForMediaBatch($productMediaCollection);

        return $this->buildMediaViewMap($productMediaCollection, $resolvedAttributes);
    }

    public function getAllForProduct(Id $productId): ProductMediaViewSet
    {
        $allActive = $this->productMediaDao->getAllActive($productId);

        if ($allActive->isEmpty()) {
            $fallback = $this->viewFactory->createFallback();
            return new ProductMediaViewSet($fallback, $fallback, []);
        }

        $resolvedAttributes = $this->resolveAttributesForMediaBatch($allActive);

        return $this->resolveMediaViewsByRole($allActive, $resolvedAttributes);
    }

    private function getMediaWithFallback(Id $productId, ProductMediaRole $role): ?ProductMedia
    {
        $productMedia = $this->productMediaDao->getActiveByRole($productId, $role);
        return $productMedia ?: $this->productMediaDao->getFirstActive($productId);
    }

    private function createViewWithResolvedAttributes(ProductMedia $productMedia): ProductMediaView
    {
        $media = $productMedia->getMedia();
        $attributes = $this->attributeService->get($media, $this->activeLocaleProvider->getActiveLocale());

        return $this->viewFactory->createForMedia($media, $attributes);
    }

    private function createViewForProductMedia(ProductMedia $productMedia, array $resolvedAttributes): ProductMediaView
    {
        $media = $productMedia->getMedia();
        $mediaId = (string) $media->getId();

        return $this->viewFactory->createForMedia(
            $media,
            $resolvedAttributes[$mediaId] ?? new MediaAttributes()
        );
    }

    private function buildMediaViewMap(ArrayCollection $productMediaCollection, array $resolvedAttributes): array
    {
        $mediaViews = [];
        foreach ($productMediaCollection as $productMedia) {
            $mediaId = (string) $productMedia->getMedia()->getId();
            $mediaViews[$mediaId] = $this->createViewForProductMedia($productMedia, $resolvedAttributes);
        }

        return $mediaViews;
    }

    private function resolveMediaViewsByRole(ArrayCollection $allActive, array $resolvedAttributes): ProductMediaViewSet
    {
        $iconRole = ProductMediaRole::from(ProductMediaRole::ICON);
        $thumbnailRole = ProductMediaRole::from(ProductMediaRole::THUMBNAIL);
        $detailRole = ProductMediaRole::from(ProductMediaRole::DETAIL);

        $icon = null;
        $thumbnail = null;
        $details = [];

        foreach ($allActive as $productMedia) {
            $roleSet = $productMedia->getRoleSet();

            if (!$icon && $roleSet->has($iconRole)) {
                $icon = $this->createViewForProductMedia($productMedia, $resolvedAttributes);
            }
            if (!$thumbnail && $roleSet->has($thumbnailRole)) {
                $thumbnail = $this->createViewForProductMedia($productMedia, $resolvedAttributes);
            }
            if ($roleSet->has($detailRole)) {
                $mediaId = (string) $productMedia->getMedia()->getId();
                $details[$mediaId] = $this->createViewForProductMedia($productMedia, $resolvedAttributes);
            }
        }

        if (!$icon || !$thumbnail) {
            $firstActiveView = $this->createViewForProductMedia($allActive->first(), $resolvedAttributes);
            $icon = $icon ?? $firstActiveView;
            $thumbnail = $thumbnail ?? $firstActiveView;
        }

        return new ProductMediaViewSet($icon, $thumbnail, $details);
    }

    private function resolveAttributesForMediaBatch(ArrayCollection $productMediaCollection): array
    {
        $mediaList = [];
        foreach ($productMediaCollection as $productMedia) {
            $mediaList[] = $productMedia->getMedia();
        }

        return $this->attributeService->getList($mediaList, $this->activeLocaleProvider->getActiveLocale());
    }
}
