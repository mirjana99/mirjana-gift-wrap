<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Plugin;

use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Exposes the gift wrap amounts as order extension attributes.
 */
class AddGiftWrapToOrder
{
    public function __construct(
        private readonly OrderExtensionFactory $extensionFactory
    ) {
    }

    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $order): OrderInterface
    {
        return $this->addAttributes($order);
    }

    public function afterGetList(
        OrderRepositoryInterface $subject,
        OrderSearchResultInterface $result
    ): OrderSearchResultInterface {
        foreach ($result->getItems() as $order) {
            $this->addAttributes($order);
        }

        return $result;
    }

    private function addAttributes(OrderInterface $order): OrderInterface
    {
        $extension = $order->getExtensionAttributes() ?? $this->extensionFactory->create();
        $extension->setGiftWrapAmount((float)$order->getData('gift_wrap_amount'));
        $extension->setBaseGiftWrapAmount((float)$order->getData('base_gift_wrap_amount'));
        $order->setExtensionAttributes($extension);

        return $order;
    }
}
