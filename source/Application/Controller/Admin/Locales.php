<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Application\Controller\Admin;

use OxidEsales\Eshop\Application\Controller\Admin\AdminDetailsController;
use OxidEsales\EshopCommunity\Internal\Domain\Locale\DataObject\Locale;
use OxidEsales\EshopCommunity\Internal\Domain\Locale\Service\LocaleServiceInterface;
use OxidEsales\EshopCommunity\Internal\Transition\Utility\ContextInterface;
use Symfony\Component\HttpFoundation\Request;

class Locales extends AdminDetailsController
{
    public function __construct(
        private readonly LocaleServiceInterface $localeService,
        private readonly ContextInterface $context,
        private readonly Request $request,
    ) {
        parent::__construct();
    }

    public function render(): string
    {
        parent::render();

        $this->_aViewData['locales'] = $this->getLocaleRows();
        $this->_aViewData['fallbackLocales'] = $this->getFallbackLocaleRows();

        return 'locales';
    }

    public function save(): void
    {
        $shopId = $this->context->getCurrentShopId();
        $assignedLocales = $this->getAssignedLocaleCodes();

        $this->updateExistingLocales($assignedLocales, $shopId);
        $this->addNewLocales($assignedLocales, $shopId);
    }

    public function delete(): void
    {
        $this->localeService->delete($this->request->request->get('localeCode'));
    }

    private function updateExistingLocales(array $assignedLocales, int $shopId): void
    {
        foreach ($this->request->request->all('locales') as $code => $data) {
            $this->localeService->update($this->createLocale($code, $data));
            $this->updateShopAssignment($code, !empty($data['active']), $assignedLocales, $shopId);
        }
    }

    private function addNewLocales(array $assignedLocales, int $shopId): void
    {
        foreach ($this->request->request->all('newLocales') as $data) {
            if (empty($data['code'])) {
                continue;
            }
            $this->localeService->add($this->createLocale($data['code'], $data));
            $this->updateShopAssignment($data['code'], !empty($data['active']), $assignedLocales, $shopId);
        }
    }

    private function updateShopAssignment(string $code, bool $active, array $assignedLocales, int $shopId): void
    {
        $isAssigned = in_array($code, $assignedLocales, true);

        if ($active && !$isAssigned) {
            $this->localeService->addToShop($code, $shopId);
        } elseif (!$active && $isAssigned) {
            $this->localeService->removeFromShop($code, $shopId);
        }
    }

    private function getLocaleRows(): array
    {
        $assignedLocales = $this->getAssignedLocaleCodes();

        return array_map(
            fn(Locale $locale): array => [
                'code' => $locale->getCode(),
                'name' => $locale->getName(),
                'fallback' => $locale->getFallbackCode(),
                'active' => in_array($locale->getCode(), $assignedLocales, true),
            ],
            $this->localeService->getAll()
        );
    }

    private function getFallbackLocaleRows(): array
    {
        return array_map(
            fn(Locale $locale): array => [
                'code' => $locale->getCode(),
                'name' => $locale->getName(),
            ],
            $this->localeService->getAll()
        );
    }

    private function getAssignedLocaleCodes(): array
    {
        return array_map(
            fn(Locale $locale): string => $locale->getCode(),
            $this->localeService->getForShop($this->context->getCurrentShopId())
        );
    }

    private function createLocale(string $code, array $data): Locale
    {
        return new Locale($code, $data['name'], $data['fallback']);
    }
}
