<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

use OxidEsales\DoctrineMigrationWrapper\MigrationsPathProvider;
use OxidEsales\DoctrineMigrationWrapper\MigrationsPathProviderInterface;

class TaggedMigrationsPathProvider implements MigrationsPathProviderInterface
{
    /** @param iterable<MigrationPathProviderInterface> $componentProviders */
    public function __construct(
        private MigrationsPathProvider $inner,
        private iterable $componentProviders
    ) {
    }

    public function getMigrationsPath($edition = null): array
    {
        $paths = $this->inner->getMigrationsPath($edition);

        foreach ($this->componentProviders as $provider) {
            if ($edition === null || strtolower($edition) === strtolower($provider->getSuiteName())) {
                $suiteName = $provider->getSuiteName();
                $existingKeysLower = array_map('strtolower', array_keys($paths));
                if (in_array(strtolower($suiteName), $existingKeysLower, true)) {
                    throw new \RuntimeException(
                        sprintf('Migration suite name "%s" is already registered.', $suiteName)
                    );
                }
                $paths[$suiteName] = $provider->getMigrationConfigPath();
            }
        }

        return $paths;
    }
}