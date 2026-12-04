<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Plugin;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Magento\Sales\Model\Order\Invoice;
use Mirjana\GiftWrap\Model\Creditmemo\RefundRequest;

/**
 * Passes creditmemo[gift_wrap_amount] from the admin form to the credit memo total collector.
 */
class CaptureGiftWrapRefund
{
    public function __construct(
        private readonly RefundRequest $refundRequest
    ) {
    }

    public function beforeCreateByOrder(CreditmemoFactory $subject, Order $order, array $data = []): ?array
    {
        $this->capture($data);
        return null;
    }

    public function beforeCreateByInvoice(CreditmemoFactory $subject, Invoice $invoice, array $data = []): ?array
    {
        $this->capture($data);
        return null;
    }

    public function afterCreateByOrder(CreditmemoFactory $subject, Creditmemo $result): Creditmemo
    {
        $this->refundRequest->set(null);
        return $result;
    }

    public function afterCreateByInvoice(CreditmemoFactory $subject, Creditmemo $result): Creditmemo
    {
        $this->refundRequest->set(null);
        return $result;
    }

    private function capture(array $data): void
    {
        $value = $data['gift_wrap_amount'] ?? null;
        $value = is_string($value) ? str_replace(',', '.', trim($value)) : $value;

        $this->refundRequest->set(is_numeric($value) ? (float)$value : null);
    }
}
