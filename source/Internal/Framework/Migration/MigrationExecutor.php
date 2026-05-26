<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Framework\Migration;

use OxidEsales\DoctrineMigrationWrapper\DoctrineApplicationBuilder;
use OxidEsales\DoctrineMigrationWrapper\MigrationAvailabilityChecker;
use OxidEsales\DoctrineMigrationWrapper\Migrations;
use OxidEsales\DoctrineMigrationWrapper\MigrationsBuilder;
use ReflectionClass;

readonly class MigrationExecutor implements MigrationExecutorInterface
{
    public function __construct(private TaggedMigrationsPathProvider $pathProvider)
    {
    }

    public function execute(): void
    {
        $this->createMigrations()->execute(Migrations::MIGRATE_COMMAND);
    }

    private function createMigrations(): Migrations
    {
        $wrapperDir = dirname((new ReflectionClass(MigrationsBuilder::class))->getFileName());

        return new Migrations(
            new DoctrineApplicationBuilder(),
            $wrapperDir . DIRECTORY_SEPARATOR . 'migrations-db.php',
            new MigrationAvailabilityChecker(),
            $this->pathProvider
        );
    }
}