<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Domain\Product\Media\Factory;

use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\Media;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaPath;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaType;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\Factory\ProductMediaViewFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Config\Dao\ShopConfigurationSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopConfigurationSetting;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopSettingType;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;

final class ProductMediaViewFactoryTest extends IntegrationTestCase
{
    public function testCreateForMediaReturnsViewWithAttributes(): void
    {
        $media = new Media(Id::generate(), new MediaPath('out/pictures/media/test.jpg'), new MediaType('image/jpeg'));
        $attributes = new MediaAttributes(['alt' => 'test alt']);

        $view = $this->get(ProductMediaViewFactoryInterface::class)->createForMedia($media, $attributes);

        $this->assertStringContainsString('test.jpg', $view->getDetailUrl());
        $this->assertSame('test alt', $view->getAttributes()->getAlt());
        $this->assertFalse($view->isFallback());
    }

    public function testCreateFallbackReturnsFallbackView(): void
    {
        $this->setConvertToWebP(false);

        $view = $this->get(ProductMediaViewFactoryInterface::class)->createFallback();

        $this->assertTrue($view->isFallback());
        $this->assertStringContainsString('nopic.jpg', $view->getDetailUrl());
        $this->assertFalse($view->getAttributes()->has('alt'));
    }

    public function testCreateFallbackUsesWebPWhenEnabled(): void
    {
        $this->setConvertToWebP(true);

        $view = $this->get(ProductMediaViewFactoryInterface::class)->createFallback();

        $this->assertTrue($view->isFallback());
        $this->assertStringContainsString('nopic.webp', $view->getDetailUrl());
    }

    private function setConvertToWebP(bool $value): void
    {
        $setting = new ShopConfigurationSetting();
        $setting->setName('blConvertImagesToWebP');
        $setting->setValue($value);
        $setting->setType(ShopSettingType::BOOLEAN);
        $setting->setShopId($this->get(ContextInterface::class)->getCurrentShopId());
        $this->get(ShopConfigurationSettingDaoInterface::class)->save($setting);
    }
}
