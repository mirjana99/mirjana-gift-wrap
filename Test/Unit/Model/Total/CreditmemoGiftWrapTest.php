<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Model\Total;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Invoice;
use Mirjana\GiftWrap\Model\Creditmemo\RefundRequest;
use Mirjana\GiftWrap\Model\Total\Creditmemo\GiftWrap;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * Order fee: 10 in order currency, 5 in base currency.
 */
class CreditmemoGiftWrapTest extends TestCase
{
    private RefundRequest $refundRequest;
    private GiftWrap $collector;

    protected function setUp(): void
    {
        $this->refundRequest = new RefundRequest();
        $this->collector = new GiftWrap($this->refundRequest);
    }

    public function testRefundsTheInvoicedFeeByDefault(): void
    {
        $creditmemo = $this->creditmemo($this->order([$this->invoice(5.0)], []));

        $creditmemo->expects($this->once())->method('setGrandTotal')->with(60.0);
        $creditmemo->expects($this->once())->method('setBaseGrandTotal')->with(55.0);

        $this->collector->collect($creditmemo);
    }

    public function testAdminCanRefundPartOfTheFee(): void
    {
        $this->refundRequest->set(2.0);
        $creditmemo = $this->creditmemo($this->order([$this->invoice(5.0)], []));

        $creditmemo->expects($this->once())->method('setGrandTotal')->with(54.0);
        $creditmemo->expects($this->once())->method('setBaseGrandTotal')->with(52.0);

        $this->collector->collect($creditmemo);
    }

    public function testSecondCreditmemoRefundsOnlyTheRest(): void
    {
        $creditmemo = $this->creditmemo($this->order([$this->invoice(5.0)], [$this->previous(2.0, false)]));

        $creditmemo->expects($this->once())->method('setBaseGrandTotal')->with(53.0);

        $this->collector->collect($creditmemo);
    }

    public function testRequestAboveTheRestIsCapped(): void
    {
        $this->refundRequest->set(100.0);
        $creditmemo = $this->creditmemo($this->order([$this->invoice(5.0)], [$this->previous(2.0, false)]));

        $creditmemo->expects($this->once())->method('setBaseGrandTotal')->with(53.0);

        $this->collector->collect($creditmemo);
    }

    public function testNothingLeftAfterFullRefund(): void
    {
        $creditmemo = $this->creditmemo($this->order([$this->invoice(5.0)], [$this->previous(5.0, false)]));
        $creditmemo->expects($this->never())->method('setGrandTotal');

        $this->collector->collect($creditmemo);
    }

    public function testCanceledCreditmemoDoesNotCount(): void
    {
        $creditmemo = $this->creditmemo($this->order([$this->invoice(5.0)], [$this->previous(5.0, true)]));
        $creditmemo->expects($this->once())->method('setBaseGrandTotal')->with(55.0);

        $this->collector->collect($creditmemo);
    }

    public function testFeeThatWasNeverInvoicedIsNotRefunded(): void
    {
        $creditmemo = $this->creditmemo($this->order([], []));
        $creditmemo->expects($this->never())->method('setGrandTotal');

        $this->collector->collect($creditmemo);
    }

    public function testZeroRequestRefundsNothing(): void
    {
        $this->refundRequest->set(0.0);
        $creditmemo = $this->creditmemo($this->order([$this->invoice(5.0)], []));
        $creditmemo->expects($this->never())->method('setGrandTotal');

        $this->collector->collect($creditmemo);
    }

    private function order(array $invoices, array $creditmemos): Order&MockObject
    {
        $order = $this->createMock(Order::class);
        $order->method('getData')->willReturnMap([
            ['gift_wrap_amount', null, 10.0],
            ['base_gift_wrap_amount', null, 5.0],
        ]);
        $order->method('getInvoiceCollection')->willReturn($invoices);
        $order->method('getCreditmemosCollection')->willReturn($creditmemos);

        return $order;
    }

    private function invoice(float $baseAmount): Invoice&MockObject
    {
        $invoice = $this->createMock(Invoice::class);
        $invoice->method('isCanceled')->willReturn(false);
        $invoice->method('getData')->willReturnMap([['base_gift_wrap_amount', null, $baseAmount]]);

        return $invoice;
    }

    private function previous(float $baseAmount, bool $canceled): Creditmemo&MockObject
    {
        $creditmemo = $this->createMock(Creditmemo::class);
        $creditmemo->method('getState')
            ->willReturn($canceled ? Creditmemo::STATE_CANCELED : Creditmemo::STATE_REFUNDED);
        $creditmemo->method('getData')->willReturnMap([['base_gift_wrap_amount', null, $baseAmount]]);

        return $creditmemo;
    }

    private function creditmemo(Order $order): Creditmemo&MockObject
    {
        $creditmemo = $this->createMock(Creditmemo::class);
        $creditmemo->method('getOrder')->willReturn($order);
        $creditmemo->method('getGrandTotal')->willReturn(50.0);
        $creditmemo->method('getBaseGrandTotal')->willReturn(50.0);

        return $creditmemo;
    }
}
