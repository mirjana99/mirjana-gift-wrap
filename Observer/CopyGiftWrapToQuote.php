<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;

/**
 * Keeps gift wrap when an admin reorders or edits an order.
 */
class CopyGiftWrapToQuote implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        /** @var Order $order */
        $order = $observer->getEvent()->getData('order');
        /** @var Quote $quote */
        $quote = $observer->getEvent()->getData('quote');

        if ((float)$order->getData('gift_wrap_amount') > 0) {
            $quote->setData('gift_wrap', 1);
        }
    }
}
