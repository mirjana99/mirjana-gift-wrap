<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Total\Creditmemo;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\Creditmemo\Total\AbstractTotal;
use Mirjana\GiftWrap\Model\Creditmemo\RefundRequest;

/**
 * Refunds up to what was invoiced and not yet refunded. By default the full remaining fee;
 * the admin can lower it on the credit memo form.
 */
class GiftWrap extends AbstractTotal
{
    public function __construct(
        private readonly RefundRequest $refundRequest,
        array $data = []
    ) {
        parent::__construct($data);
    }

    public function collect(Creditmemo $creditmemo)
    {
        $order = $creditmemo->getOrder();
        $orderAmount = (float)$order->getData('gift_wrap_amount');
        $orderBaseAmount = (float)$order->getData('base_gift_wrap_amount');
        if ($orderAmount <= 0 || $orderBaseAmount <= 0) {
            return $this;
        }

        $refundableBase = $this->getInvoicedBase($order) - $this->getRefundedBase($order);
        if ($refundableBase <= 0) {
            return $this;
        }

        $requested = $this->refundRequest->get();
        $baseAmount = $requested === null ? $refundableBase : min($requested, $refundableBase);
        if ($baseAmount <= 0) {
            return $this;
        }

        $amount = round($baseAmount * $orderAmount / $orderBaseAmount, 2);

        $creditmemo->setData('gift_wrap_amount', $amount);
        $creditmemo->setData('base_gift_wrap_amount', $baseAmount);
        $creditmemo->setGrandTotal($creditmemo->getGrandTotal() + $amount);
        $creditmemo->setBaseGrandTotal($creditmemo->getBaseGrandTotal() + $baseAmount);

        return $this;
    }

    private function getInvoicedBase(Order $order): float
    {
        $sum = 0.0;
        foreach ($order->getInvoiceCollection() ?: [] as $invoice) {
            if (!$invoice->isCanceled()) {
                $sum += (float)$invoice->getData('base_gift_wrap_amount');
            }
        }
        return $sum;
    }

    private function getRefundedBase(Order $order): float
    {
        $sum = 0.0;
        foreach ($order->getCreditmemosCollection() ?: [] as $creditmemo) {
            if ((int)$creditmemo->getState() !== Creditmemo::STATE_CANCELED) {
                $sum += (float)$creditmemo->getData('base_gift_wrap_amount');
            }
        }
        return $sum;
    }
}
