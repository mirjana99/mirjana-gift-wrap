<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\Order;

class CopyGiftWrapToOrder implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        /** @var Quote $quote */
        $quote = $observer->getEvent()->getData('quote');
        /** @var Order $order */
        $order = $observer->getEvent()->getData('order');

        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
        $amount = (float)$address->getData('gift_wrap_amount');
        if ($amount <= 0) {
            return;
        }

        $order->setData('gift_wrap_amount', $amount);
        $order->setData('base_gift_wrap_amount', (float)$address->getData('base_gift_wrap_amount'));
    }
}
