<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address;
use Magento\Sales\Model\Order;
use Mirjana\GiftWrap\Observer\CopyGiftWrapToOrder;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class CopyGiftWrapToOrderTest extends TestCase
{
    public function testCopiesAmountsFromTheShippingAddress(): void
    {
        $order = new DataObject();

        (new CopyGiftWrapToOrder())->execute($this->observer($this->quote(10.0, 5.0), $order));

        $this->assertSame(10.0, $order->getData('gift_wrap_amount'));
        $this->assertSame(5.0, $order->getData('base_gift_wrap_amount'));
    }

    public function testOrderWithoutGiftWrapIsUntouched(): void
    {
        $order = $this->createMock(Order::class);
        $order->expects($this->never())->method('setData');

        (new CopyGiftWrapToOrder())->execute($this->observer($this->quote(0.0, 0.0), $order));
    }

    private function quote(float $amount, float $baseAmount): Quote&MockObject
    {
        $address = $this->createMock(Address::class);
        $address->method('getData')->willReturnMap([
            ['gift_wrap_amount', null, $amount],
            ['base_gift_wrap_amount', null, $baseAmount],
        ]);

        $quote = $this->createMock(Quote::class);
        $quote->method('isVirtual')->willReturn(false);
        $quote->method('getShippingAddress')->willReturn($address);

        return $quote;
    }

    private function observer(Quote $quote, object $order): Observer
    {
        return new Observer(['event' => new Event(['quote' => $quote, 'order' => $order])]);
    }
}
