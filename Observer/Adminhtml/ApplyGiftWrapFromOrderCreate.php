<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Observer\Adminhtml;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\AdminOrder\Create;
use Mirjana\GiftWrap\Model\Validator;

/**
 * Reads the gift wrap checkbox from the admin "Create New Order" page.
 */
class ApplyGiftWrapFromOrderCreate implements ObserverInterface
{
    public function __construct(
        private readonly Validator $validator
    ) {
    }

    public function execute(Observer $observer): void
    {
        $request = $observer->getEvent()->getData('request');
        if (!is_array($request) || !isset($request['order']['gift_wrap'])) {
            return;
        }

        /** @var Create $orderCreate */
        $orderCreate = $observer->getEvent()->getData('order_create_model');
        $quote = $orderCreate->getQuote();
        $enabled = (bool)$request['order']['gift_wrap'] && $this->validator->isAvailable($quote);

        $quote->setData('gift_wrap', $enabled ? 1 : 0);
        $orderCreate->setRecollect(true);
    }
}
