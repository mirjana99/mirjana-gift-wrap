<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;
use Mirjana\GiftWrap\Model\Config;
use Mirjana\GiftWrap\Model\Validator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    private Config&MockObject $config;
    private Validator $validator;

    protected function setUp(): void
    {
        $this->config = $this->createMock(Config::class);
        $this->validator = new Validator($this->config);
    }

    public function testShippableCartWithItemsIsAvailable(): void
    {
        $this->config->method('isEnabled')->willReturn(true);

        $this->assertTrue($this->validator->isAvailable($this->quote(2, false)));
        $this->validator->validate($this->quote(2, false), true);
    }

    public function testDisabledFeatureIsRejected(): void
    {
        $this->config->method('isEnabled')->willReturn(false);

        $this->assertFalse($this->validator->isAvailable($this->quote(2, false)));
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('Gift wrapping is not available.');
        $this->validator->validate($this->quote(2, false), true);
    }

    public function testEmptyCartIsRejected(): void
    {
        $this->config->method('isEnabled')->willReturn(true);

        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('The cart is empty.');
        $this->validator->validate($this->quote(0, false), true);
    }

    public function testVirtualCartIsRejected(): void
    {
        $this->config->method('isEnabled')->willReturn(true);

        $this->assertFalse($this->validator->isAvailable($this->quote(1, true)));
        $this->expectException(LocalizedException::class);
        $this->expectExceptionMessage('only available for orders that are shipped');
        $this->validator->validate($this->quote(1, true), true);
    }

    public function testRemovingIsAlwaysAllowed(): void
    {
        $this->config->expects($this->never())->method('isEnabled');

        $this->validator->validate($this->quote(0, true), false);
        $this->addToAssertionCount(1);
    }

    private function quote(int $itemsCount, bool $virtual): Quote&MockObject
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getStoreId')->willReturn(1);
        $quote->method('getData')->willReturnMap([['items_count', null, $itemsCount]]);
        $quote->method('isVirtual')->willReturn($virtual);

        return $quote;
    }
}
