<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer;

use Meilisearch\Client;

readonly class MeilisearchIndexConfigurator
{
    public function __construct(
        private Client $client,
        private string $ollamaUrl,
        private bool $ollamaEnabled,
    ) {
    }

    public function configure(int $languageId): void
    {
        $index = $this->client->index("products_$languageId");

        $index->updateSearchableAttributes([
            'title',
            'short_desc',
            'long_desc',
        ]);

        $index->updateFilterableAttributes([
            'active',
            'issearch',
            'category_ids',
            'vendor_id',
            'manufacturer_id',
        ]);

        $index->updateSortableAttributes([
            'price',
            'title',
        ]);

        if ($this->ollamaEnabled) {
            $index->updateEmbedders([
                'ollama' => [
                    'source'           => 'ollama',
                    'url'              => "$this->ollamaUrl/api/embeddings",
                    'model'            => 'nomic-embed-text',
                    'documentTemplate' => '{{ doc.title }} {{ doc.short_desc }} {{ doc.long_desc }}',
                ],
            ]);
        }
    }
}
