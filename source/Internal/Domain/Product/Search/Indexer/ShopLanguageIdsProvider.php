<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer;

use OxidEsales\EshopCommunity\Internal\Framework\Config\Dao\ShopConfigurationSettingDaoInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Dao\EntryDoesNotExistDaoException;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;

readonly class ShopLanguageIdsProvider
{
    public function __construct(
        private ShopConfigurationSettingDaoInterface $shopConfigurationSettingDao,
        private ContextInterface $context,
    ) {
    }

    /** @return list<int> */
    public function getLanguageIds(): array
    {
        try {
            $params = $this->shopConfigurationSettingDao->get(
                'aLanguageParams',
                $this->context->getCurrentShopId()
            )->getValue();
        } catch (EntryDoesNotExistDaoException) {
            return [0];
        }

        if (!is_array($params) || $params === []) {
            return [0];
        }

        return array_values(array_map(
            fn(array $langParam) => (int) $langParam['baseId'],
            $params
        ));
    }
}
