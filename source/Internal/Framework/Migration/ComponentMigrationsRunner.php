<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

use Doctrine\Migrations\Configuration\Connection\ExistingConnection;
use Doctrine\Migrations\Configuration\Migration\YamlFile;
use Doctrine\Migrations\DependencyFactory;
use Doctrine\Migrations\MigratorConfiguration;
final class ComponentMigrationsRunner
{
    /** @param iterable<MigrationPathProviderInterface> $providers */
    public function __construct(
        private readonly MigrationConnectionFactory $connectionFactory,
        private readonly MigrationAvailabilityCheckerInterface $migrationAvailabilityChecker,
        private readonly iterable $providers
    ) {
    }

    public function run(): void
    {
        $providers = iterator_to_array($this->providers, false);

        if ($providers === []) {
            return;
        }

        $connectionLoader = null;

        foreach ($providers as $provider) {
            if (!$this->migrationAvailabilityChecker->migrationExists($provider->getMigrationConfigPath())) {
                continue;
            }

            $connectionLoader ??= new ExistingConnection($this->connectionFactory->getConnection());

            $dependencyFactory = DependencyFactory::fromConnection(
                new YamlFile($provider->getMigrationConfigPath()),
                $connectionLoader
            );

            $dependencyFactory->getMetadataStorage()->ensureInitialized();

            $version = $dependencyFactory->getVersionAliasResolver()->resolveVersionAlias('latest');
            $plan = $dependencyFactory->getMigrationPlanCalculator()->getPlanUntilVersion($version);
            $dependencyFactory->getMigrator()->migrate($plan, new MigratorConfiguration());
        }
    }
}