<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Model\Total;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Invoice;
use Mirjana\GiftWrap\Model\Total\Invoice\GiftWrap;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class InvoiceGiftWrapTest extends TestCase
{
    public function testFirstInvoiceGetsTheFee(): void
    {
        $invoice = $this->invoice($this->order(10.0, []), 100.0);

        $invoice->expects($this->once())->method('setGrandTotal')->with(110.0);
        $invoice->expects($this->once())->method('setBaseGrandTotal')->with(105.0);

        (new GiftWrap())->collect($invoice);
    }

    public function testFeeIsNotChargedTwice(): void
    {
        $previous = $this->createMock(Invoice::class);
        $previous->method('getData')->willReturnMap([['gift_wrap_amount', null, 10.0]]);
        $previous->method('isCanceled')->willReturn(false);

        $invoice = $this->invoice($this->order(10.0, [$previous]), 100.0);
        $invoice->expects($this->never())->method('setGrandTotal');

        (new GiftWrap())->collect($invoice);
    }

    public function testCanceledInvoiceDoesNotCount(): void
    {
        $canceled = $this->createMock(Invoice::class);
        $canceled->method('getData')->willReturnMap([['gift_wrap_amount', null, 10.0]]);
        $canceled->method('isCanceled')->willReturn(true);

        $invoice = $this->invoice($this->order(10.0, [$canceled]), 100.0);
        $invoice->expects($this->once())->method('setGrandTotal')->with(110.0);

        (new GiftWrap())->collect($invoice);
    }

    public function testOrderWithoutGiftWrapIsUntouched(): void
    {
        $invoice = $this->invoice($this->order(0.0, []), 100.0);
        $invoice->expects($this->never())->method('setGrandTotal');

        (new GiftWrap())->collect($invoice);
    }

    private function order(float $amount, array $invoices): Order&MockObject
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnMap([
            ['gift_wrap_amount', null, $amount],
            ['base_gift_wrap_amount', null, $amount / 2],
        ]);
        $order->method('getInvoiceCollection')->willReturn($invoices);

        return $order;
    }

    private function invoice(Order $order, float $grandTotal): Invoice&MockObject
    {
        $invoice = $this->createMock(Invoice::class);
        $invoice->method('getOrder')->willReturn($order);
        $invoice->method('getGrandTotal')->willReturn($grandTotal);
        $invoice->method('getBaseGrandTotal')->willReturn($grandTotal);

        return $invoice;
    }
}
