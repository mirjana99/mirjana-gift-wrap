<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Model\Total;

use Magento\Framework\Phrase;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Api\Data\ShippingInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Item;
use Mirjana\GiftWrap\Model\Config;
use Mirjana\GiftWrap\Model\Total\Quote\GiftWrap;
use Mirjana\GiftWrap\Model\Validator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class QuoteGiftWrapTest extends TestCase
{
    private Validator&MockObject $validator;
    private GiftWrap $collector;

    protected function setUp(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('getPrice')->willReturn(5.0);
        $config->method('getLabel')->willReturn('Gift Wrapping');

        // Store currency is double the base currency.
        $priceCurrency = $this->createMock(PriceCurrencyInterface::class);
        $priceCurrency->method('convertAndRound')->willReturnCallback(fn ($amount) => $amount * 2);

        $this->validator = $this->createMock(Validator::class);
        $this->collector = new GiftWrap($config, $this->validator, $priceCurrency);
    }

    public function testAddsFeeToTheAddressWithItems(): void
    {
        $this->validator->method('isAvailable')->willReturn(true);
        $total = $this->total();

        $this->collector->collect($this->quote(true), $this->assignment(true), $total);

        $this->assertSame(10.0, $total->getTotalAmount('gift_wrap'));
        $this->assertSame(5.0, $total->getBaseTotalAmount('gift_wrap'));
    }

    public function testAddressWithoutItemsGetsNoFee(): void
    {
        $this->validator->method('isAvailable')->willReturn(true);
        $total = $this->total();

        $this->collector->collect($this->quote(true), $this->assignment(false), $total);

        $this->assertEquals(0, $total->getTotalAmount('gift_wrap'));
    }

    public function testNoFeeWhenCustomerDidNotChooseGiftWrap(): void
    {
        $this->validator->expects($this->never())->method('isAvailable');
        $total = $this->total();

        $this->collector->collect($this->quote(false), $this->assignment(true), $total);

        $this->assertEquals(0, $total->getTotalAmount('gift_wrap'));
    }

    public function testNoFeeWhenNoLongerAvailable(): void
    {
        $this->validator->method('isAvailable')->willReturn(false);
        $total = $this->total();

        $this->collector->collect($this->quote(true), $this->assignment(true), $total);

        $this->assertEquals(0, $total->getTotalAmount('gift_wrap'));
    }

    public function testFetchShowsRowOnlyWhenApplied(): void
    {
        $total = $this->total();
        $this->assertSame([], $this->collector->fetch($this->quote(true), $total));

        $total->setTotalAmount('gift_wrap', 10.0);
        $row = $this->collector->fetch($this->quote(true), $total);

        $this->assertSame('gift_wrap', $row['code']);
        $this->assertSame(10.0, $row['value']);
        $this->assertInstanceOf(Phrase::class, $row['title']);
        $this->assertSame('Gift Wrapping', $row['title']->render());
    }

    public function testFetchWorksWhenTotalsAreReadFromTheAddress(): void
    {
        // TotalsReader builds the total with setData() from the saved address.
        $total = $this->total();
        $total->setData(['gift_wrap_amount' => '10.0000']);

        $this->assertSame(10.0, $this->collector->fetch($this->quote(true), $total)['value']);
    }

    private function quote(bool $giftWrap): Quote&MockObject
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getStoreId')->willReturn(1);
        $quote->method('getData')->willReturnMap([['gift_wrap', null, $giftWrap ? 1 : 0]]);

        return $quote;
    }

    private function assignment(bool $withItems): ShippingAssignmentInterface&MockObject
    {
        $shipping = $this->createMock(ShippingInterface::class);
        $shipping->method('getAddress')->willReturn($this->createMock(Address::class));

        $assignment = $this->createMock(ShippingAssignmentInterface::class);
        $assignment->method('getShipping')->willReturn($shipping);
        $assignment->method('getItems')->willReturn($withItems ? [$this->createMock(Item::class)] : []);

        return $assignment;
    }

    private function total(): Total
    {
        return new Total([], new Json());
    }
}
