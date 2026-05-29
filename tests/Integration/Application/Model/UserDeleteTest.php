<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Application\Model;

use OxidEsales\Eshop\Application\Model\User;
use OxidEsales\Eshop\Core\Field;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;
use OxidEsales\EshopCommunity\Tests\Integration\IntegrationTestCase;

final class UserDeleteTest extends IntegrationTestCase
{
    private const USER_ID = 'test_user_delete_id';

    public function setUp(): void
    {
        parent::setUp();
        $this->createUser(self::USER_ID);
    }

    public function testDeleteByIdWithoutLoadCascadesToRelatedTables(): void
    {
        $this->createGroupMembership(self::USER_ID);

        $this->assertSame(
            self::USER_ID,
            $this->fetchGroupMembership(self::USER_ID),
            'Precondition: group membership exists before delete'
        );

        $user = oxNew(User::class);
        $user->delete(self::USER_ID);

        $this->assertFalse(
            $this->fetchGroupMembership(self::USER_ID),
            'Group membership must be removed when user is deleted by ID'
        );
    }

    private function createUser(string $userId): void
    {
        $user = oxNew(User::class);
        $user->setId($userId);
        $user->oxuser__oxusername = new Field('test_delete@example.com');
        $user->oxuser__oxshopid = new Field(1);
        $user->save();
    }

    private function createGroupMembership(string $userId): void
    {
        $queryBuilder = $this->get(QueryBuilderFactoryInterface::class)->create();
        $queryBuilder
            ->insert('oxobject2group')
            ->values([
                'oxid' => ':oxid',
                'oxshopid' => ':oxshopid',
                'oxobjectid' => ':oxobjectid',
                'oxgroupsid' => ':oxgroupsid',
            ])
            ->setParameters([
                'oxid' => 'test_o2g_id',
                'oxshopid' => 1,
                'oxobjectid' => $userId,
                'oxgroupsid' => 'oxidadmin',
            ]);
        $queryBuilder->execute();
    }

    private function fetchGroupMembership(string $userId): mixed
    {
        $queryBuilder = $this->get(QueryBuilderFactoryInterface::class)->create();
        $queryBuilder
            ->select('oxobjectid')
            ->from('oxobject2group')
            ->where('oxobjectid = :oxobjectid')
            ->setParameter('oxobjectid', $userId);

        return $queryBuilder->execute()->fetchOne();
    }
}
