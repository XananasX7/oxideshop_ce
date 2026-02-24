<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Product\Search\Indexer;

use Meilisearch\Client;
use Meilisearch\Endpoints\Indexes;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Search\Indexer\MeilisearchIndexConfigurator;
use PHPUnit\Framework\TestCase;

final class MeilisearchIndexConfiguratorTest extends TestCase
{
    private Indexes $indexMock;
    private MeilisearchIndexConfigurator $configurator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->indexMock = $this->createMock(Indexes::class);

        $client = $this->createMock(Client::class);
        $client->method('index')->willReturn($this->indexMock);

        $this->configurator = new MeilisearchIndexConfigurator($client, 'http://ollama:11434', true);
    }

    public function testConfigureUsesCorrectIndexNameForLanguage(): void
    {
        $client = $this->createMock(Client::class);
        $client->expects($this->once())
            ->method('index')
            ->with('products_2')
            ->willReturn($this->createMock(Indexes::class));

        (new MeilisearchIndexConfigurator($client, 'http://ollama:11434', true))->configure(2);
    }

    public function testConfigureSetsSearchableAttributesInCorrectOrder(): void
    {
        $this->indexMock->expects($this->once())
            ->method('updateSearchableAttributes')
            ->with(['title', 'short_desc', 'long_desc']);

        $this->configurator->configure(0);
    }

    public function testConfigureSetsFilterableAttributes(): void
    {
        $this->indexMock->expects($this->once())
            ->method('updateFilterableAttributes')
            ->with(['active', 'issearch', 'category_ids', 'vendor_id', 'manufacturer_id']);

        $this->configurator->configure(0);
    }

    public function testConfigureSetsSortableAttributes(): void
    {
        $this->indexMock->expects($this->once())
            ->method('updateSortableAttributes')
            ->with(['price', 'title']);

        $this->configurator->configure(0);
    }

    public function testConfigureSetsOllamaEmbedderWithCorrectUrl(): void
    {
        $this->indexMock->expects($this->once())
            ->method('updateEmbedders')
            ->with([
                'ollama' => [
                    'source'           => 'ollama',
                    'url'              => 'http://ollama:11434/api/embeddings',
                    'model'            => 'nomic-embed-text',
                    'documentTemplate' => '{{ doc.title }} {{ doc.short_desc }} {{ doc.long_desc }}',
                ],
            ]);

        $this->configurator->configure(0);
    }

    public function testOllamaUrlIsInjectedFromConstructor(): void
    {
        $customUrl = 'http://my-ollama-host:9999';
        $indexMock = $this->createMock(Indexes::class);

        $client = $this->createMock(Client::class);
        $client->method('index')->willReturn($indexMock);

        $indexMock->expects($this->once())
            ->method('updateEmbedders')
            ->with($this->callback(
                fn(array $embedders) => $embedders['ollama']['url'] === "$customUrl/api/embeddings"
            ));

        (new MeilisearchIndexConfigurator($client, $customUrl, true))->configure(0);
    }

    public function testConfigureSkipsEmbeddersWhenOllamaIsDisabled(): void
    {
        $this->indexMock->expects($this->never())->method('updateEmbedders');

        (new MeilisearchIndexConfigurator(
            $this->createClientReturning($this->indexMock),
            'http://ollama:11434',
            false
        ))->configure(0);
    }

    public function testConfigureStillSetsOtherAttributesWhenOllamaIsDisabled(): void
    {
        $this->indexMock->expects($this->once())->method('updateSearchableAttributes');
        $this->indexMock->expects($this->once())->method('updateFilterableAttributes');
        $this->indexMock->expects($this->once())->method('updateSortableAttributes');

        (new MeilisearchIndexConfigurator(
            $this->createClientReturning($this->indexMock),
            'http://ollama:11434',
            false
        ))->configure(0);
    }

    private function createClientReturning(Indexes $index): Client
    {
        $client = $this->createMock(Client::class);
        $client->method('index')->willReturn($index);
        return $client;
    }
}
