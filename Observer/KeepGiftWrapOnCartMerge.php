<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Quote\Model\Quote;

/**
 * Quote::merge() copies items and the coupon only, so a guest's gift wrap choice would be lost on login.
 */
class KeepGiftWrapOnCartMerge implements ObserverInterface
{
    public function execute(Observer $observer): void
    {
        /** @var Quote $quote */
        $quote = $observer->getEvent()->getData('quote');
        /** @var Quote $source */
        $source = $observer->getEvent()->getData('source');

        if ($source && (int)$source->getData('gift_wrap') === 1) {
            $quote->setData('gift_wrap', 1);
        }
    }
}
