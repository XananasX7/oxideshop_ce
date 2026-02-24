<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search\Indexer;

use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\ShopLanguageIdsProvider;
use OxidEsales\EshopCommunity\Internal\Framework\Config\Dao\ShopConfigurationSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Config\DataObject\ShopConfigurationSetting;
use OxidEsales\EshopCommunity\Internal\Framework\Dao\EntryDoesNotExistDaoException;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use PHPUnit\Framework\TestCase;

final class ShopLanguageIdsProviderTest extends TestCase
{
    public function testReturnsLanguageIdsFromConfig(): void
    {
        $context = $this->createStub(ContextInterface::class);
        $context->method('getCurrentShopId')->willReturn(1);

        $setting = $this->createStub(ShopConfigurationSetting::class);
        $setting->method('getValue')->willReturn([
            'de' => ['baseId' => 0],
            'en' => ['baseId' => 1],
        ]);

        $dao = $this->createStub(ShopConfigurationSettingDaoInterface::class);
        $dao->method('get')->with('aLanguageParams', 1)->willReturn($setting);

        $provider = new ShopLanguageIdsProvider($dao, $context);

        $this->assertSame([0, 1], $provider->getLanguageIds());
    }

    public function testReturnsFallbackWhenConfigEntryDoesNotExist(): void
    {
        $context = $this->createStub(ContextInterface::class);
        $context->method('getCurrentShopId')->willReturn(1);

        $dao = $this->createStub(ShopConfigurationSettingDaoInterface::class);
        $dao->method('get')->willThrowException(new EntryDoesNotExistDaoException());

        $provider = new ShopLanguageIdsProvider($dao, $context);

        $this->assertSame([0], $provider->getLanguageIds());
    }

    public function testReturnsFallbackWhenConfigValueIsNotArray(): void
    {
        $context = $this->createStub(ContextInterface::class);
        $context->method('getCurrentShopId')->willReturn(1);

        $setting = $this->createStub(ShopConfigurationSetting::class);
        $setting->method('getValue')->willReturn('invalid');

        $dao = $this->createStub(ShopConfigurationSettingDaoInterface::class);
        $dao->method('get')->willReturn($setting);

        $provider = new ShopLanguageIdsProvider($dao, $context);

        $this->assertSame([0], $provider->getLanguageIds());
    }

    public function testReturnsFallbackWhenConfigValueIsEmptyArray(): void
    {
        $context = $this->createStub(ContextInterface::class);
        $context->method('getCurrentShopId')->willReturn(1);

        $setting = $this->createStub(ShopConfigurationSetting::class);
        $setting->method('getValue')->willReturn([]);

        $dao = $this->createStub(ShopConfigurationSettingDaoInterface::class);
        $dao->method('get')->willReturn($setting);

        $provider = new ShopLanguageIdsProvider($dao, $context);

        $this->assertSame([0], $provider->getLanguageIds());
    }
}
