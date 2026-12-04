<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Total\Invoice;

use Magento\Sales\Model\Order\Invoice;
use Magento\Sales\Model\Order\Invoice\Total\AbstractTotal;

class GiftWrap extends AbstractTotal
{
    /**
     * The whole fee goes on the first invoice, like shipping.
     */
    public function collect(Invoice $invoice)
    {
        $order = $invoice->getOrder();
        $amount = (float)$order->getData('gift_wrap_amount');
        $baseAmount = (float)$order->getData('base_gift_wrap_amount');
        if ($amount <= 0) {
            return $this;
        }

        foreach ($order->getInvoiceCollection() as $previousInvoice) {
            if ((float)$previousInvoice->getData('gift_wrap_amount') > 0 && !$previousInvoice->isCanceled()) {
                return $this;
            }
        }

        $invoice->setData('gift_wrap_amount', $amount);
        $invoice->setData('base_gift_wrap_amount', $baseAmount);
        $invoice->setGrandTotal($invoice->getGrandTotal() + $amount);
        $invoice->setBaseGrandTotal($invoice->getBaseGrandTotal() + $baseAmount);

        return $this;
    }
}
