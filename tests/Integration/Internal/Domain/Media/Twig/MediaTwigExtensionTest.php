<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Integration\Internal\Domain\Media\Twig;

use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Twig\MediaTwigExtension;
use OxidEsales\EshopCommunity\Internal\Domain\Product\Media\DataObject\ProductMediaView;
use PHPUnit\Framework\TestCase;

final class MediaTwigExtensionTest extends TestCase
{
    private MediaTwigExtension $extension;

    protected function setUp(): void
    {
        parent::setUp();
        $this->extension = new MediaTwigExtension();
    }

    public function testReturnsAltAttributeWhenSet(): void
    {
        $media = $this->createMediaView(new MediaAttributes(['alt' => 'Red back view']));

        $this->assertSame('Red back view', $this->extension->imageAlt($media, 'Fallback Title'));
    }

    public function testReturnsFallbackWhenAltMissing(): void
    {
        $media = $this->createMediaView(new MediaAttributes());

        $this->assertSame('Stan Smith', $this->extension->imageAlt($media, 'Stan Smith'));
    }

    public function testReturnsFallbackWhenAltIsEmptyString(): void
    {
        $media = $this->createMediaView(new MediaAttributes(['alt' => '']));

        $this->assertSame('Stan Smith', $this->extension->imageAlt($media, 'Stan Smith'));
    }

    public function testReturnsEmptyWhenAltMissingAndNoFallback(): void
    {
        $media = $this->createMediaView(new MediaAttributes());

        $this->assertSame('', $this->extension->imageAlt($media));
    }

    public function testStripsHtmlFromFallback(): void
    {
        $media = $this->createMediaView(new MediaAttributes());

        $this->assertSame('Stan Smith', $this->extension->imageAlt($media, '<b>Stan</b> Smith'));
    }

    public function testTrimsFallback(): void
    {
        $media = $this->createMediaView(new MediaAttributes());

        $this->assertSame('Stan Smith', $this->extension->imageAlt($media, '  Stan Smith   '));
    }

    public function testDoesNotStripOrTrimExplicitAlt(): void
    {
        $media = $this->createMediaView(new MediaAttributes(['alt' => '  <em>Bold</em> alt  ']));

        $this->assertSame('  <em>Bold</em> alt  ', $this->extension->imageAlt($media, 'fallback'));
    }

    private function createMediaView(MediaAttributes $attributes): ProductMediaView
    {
        return new ProductMediaView(
            detailUrl: '',
            iconUrl: '',
            zoomUrl: '',
            thumbnailUrl: '',
            attributes: $attributes,
        );
    }
}
