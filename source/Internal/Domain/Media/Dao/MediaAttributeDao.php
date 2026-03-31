<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Media\Dao;

use Doctrine\DBAL\ArrayParameterType;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttribute;
use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Framework\Database\ConnectionFactoryInterface;
use OxidEsales\EshopCommunity\Internal\Framework\Database\Id;
use OxidEsales\EshopCommunity\Internal\Framework\Database\QueryBuilderFactoryInterface;

readonly class MediaAttributeDao implements MediaAttributeDaoInterface
{
    private const string TABLE = 'oxmedia_attributes';

    public function __construct(
        private QueryBuilderFactoryInterface $queryBuilderFactory,
        private ConnectionFactoryInterface $connectionFactory,
    ) {
    }

    public function getByMediaAndLocale(Id $mediaId, string $localeCode, int $shopId): MediaAttributes
    {
        $rows = $this->queryBuilderFactory
            ->create()
            ->select('name', 'value')
            ->from(self::TABLE)
            ->where('media_id = :media_id')
            ->andWhere('locale_code = :locale_code')
            ->andWhere('shop_id = :shop_id')
            ->setParameter('media_id', $mediaId)
            ->setParameter('locale_code', $localeCode)
            ->setParameter('shop_id', $shopId)
            ->executeQuery()
            ->fetchAllAssociative();

        $mapped = [];
        foreach ($rows as $row) {
            $mapped[$row['name']] = $row['value'];
        }
        return new MediaAttributes($mapped);
    }

    /** @return array<string, MediaAttributes> */
    public function getByMediaIdsAndLocale(array $mediaIds, string $localeCode, int $shopId): array
    {
        if (empty($mediaIds)) {
            return [];
        }

        $queryBuilder = $this->queryBuilderFactory->create()
            ->select('media_id', 'name', 'value')
            ->from(self::TABLE)
            ->where('locale_code = :locale_code')
            ->andWhere('shop_id = :shop_id')
            ->setParameter('locale_code', $localeCode)
            ->setParameter('shop_id', $shopId);

        $queryBuilder->andWhere(
            'media_id IN (' .
            $queryBuilder->createNamedParameter(array_map('strval', $mediaIds), ArrayParameterType::STRING)
            . ')'
        );

        $attributesByMediaId = [];
        foreach ($queryBuilder->executeQuery()->fetchAllAssociative() as $row) {
            $attributesByMediaId[$row['media_id']][$row['name']] = $row['value'];
        }

        return array_map(
            fn(array $attributes) => new MediaAttributes($attributes),
            $attributesByMediaId
        );
    }

    public function upsert(MediaAttribute $attribute): void
    {
        $this->connectionFactory->create()->transactional(function () use ($attribute): void {
            $this->delete(
                $attribute->getMediaId(),
                $attribute->getName(),
                $attribute->getLocaleCode(),
                $attribute->getShopId()
            );
            $this->queryBuilderFactory
                ->create()
                ->insert(self::TABLE)
                ->values([
                    'id'          => ':id',
                    'media_id'    => ':media_id',
                    'locale_code' => ':locale_code',
                    'shop_id'     => ':shop_id',
                    'name'        => ':name',
                    'value'       => ':value',
                ])
                ->setParameters([
                    'id'          => (string) $attribute->getId(),
                    'media_id'    => (string) $attribute->getMediaId(),
                    'locale_code' => $attribute->getLocaleCode(),
                    'shop_id'     => $attribute->getShopId(),
                    'name'        => $attribute->getName(),
                    'value'       => $attribute->getValue(),
                ])
                ->executeStatement();
        });
    }

    public function delete(Id $mediaId, string $name, string $localeCode, int $shopId): void
    {
        $this->queryBuilderFactory
            ->create()
            ->delete(self::TABLE)
            ->where('media_id = :media_id')
            ->andWhere('name = :name')
            ->andWhere('locale_code = :locale_code')
            ->andWhere('shop_id = :shop_id')
            ->setParameter('media_id', $mediaId)
            ->setParameter('name', $name)
            ->setParameter('locale_code', $localeCode)
            ->setParameter('shop_id', $shopId)
            ->executeStatement();
    }

    public function deleteAllForMedia(Id $mediaId): void
    {
        $this->queryBuilderFactory
            ->create()
            ->delete(self::TABLE)
            ->where('media_id = :media_id')
            ->setParameter('media_id', $mediaId)
            ->executeStatement();
    }
}
