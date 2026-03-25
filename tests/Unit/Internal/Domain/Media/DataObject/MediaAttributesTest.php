<?php

/**
 * Copyright © OXID eSales AG. All rights reserved.
 * See LICENSE file for license details.
 */

declare(strict_types=1);

namespace OxidEsales\EshopCommunity\Tests\Unit\Internal\Domain\Media\DataObject;

use OxidEsales\EshopCommunity\Internal\Domain\Media\DataObject\MediaAttributes;
use OxidEsales\EshopCommunity\Internal\Domain\Media\Exception\AttributeNotFoundException;
use PHPUnit\Framework\TestCase;

final class MediaAttributesTest extends TestCase
{
    public function testHasReturnsFalseForMissingAttribute(): void
    {
        $attributes = new MediaAttributes();

        $this->assertFalse($attributes->has('alt'));
    }

    public function testHasReturnsTrueForExistingAttribute(): void
    {
        $attributes = new MediaAttributes();
        $attributes->add('alt', 'alt text');

        $this->assertTrue($attributes->has('alt'));
    }

    public function testGetReturnsValueForExistingAttribute(): void
    {
        $attributes = new MediaAttributes();
        $attributes->add('alt', 'alt text');

        $this->assertSame('alt text', $attributes->get('alt'));
    }

    public function testGetThrowsForMissingAttribute(): void
    {
        $attributes = new MediaAttributes();

        $this->expectException(AttributeNotFoundException::class);
        $attributes->get('alt');
    }

    public function testAddReplacesPreviousValue(): void
    {
        $attributes = new MediaAttributes();
        $attributes->add('alt', 'first');
        $attributes->add('alt', 'second');

        $this->assertSame('second', $attributes->get('alt'));
    }

    public function testSetReplacesAllAttributes(): void
    {
        $attributes = new MediaAttributes();
        $attributes->add('alt', 'old alt');
        $attributes->set(['alt' => 'alt text', 'title' => 'title text']);

        $this->assertSame('alt text', $attributes->get('alt'));
        $this->assertSame('title text', $attributes->get('title'));
    }

    public function testSetClearsPreviousAttributes(): void
    {
        $attributes = new MediaAttributes();
        $attributes->add('alt', 'alt text');
        $attributes->set(['title' => 'title text']);

        $this->assertFalse($attributes->has('alt'));
        $this->assertTrue($attributes->has('title'));
    }

    public function testGetAltReturnsAltValue(): void
    {
        $attributes = new MediaAttributes();
        $attributes->add('alt', 'my alt text');

        $this->assertSame('my alt text', $attributes->getAlt());
    }

    public function testGetAltThrowsWhenMissing(): void
    {
        $attributes = new MediaAttributes();

        $this->expectException(AttributeNotFoundException::class);
        $attributes->getAlt();
    }
}
