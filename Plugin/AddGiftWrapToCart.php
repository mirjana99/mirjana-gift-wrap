<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Plugin;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Api\Data\CartExtensionFactory;
use Magento\Quote\Api\Data\CartInterface;

/**
 * Exposes the gift_wrap flag as a cart extension attribute.
 */
class AddGiftWrapToCart
{
    public function __construct(
        private readonly CartExtensionFactory $extensionFactory
    ) {
    }

    public function afterGet(CartRepositoryInterface $subject, CartInterface $cart): CartInterface
    {
        return $this->addAttribute($cart);
    }

    public function afterGetActive(CartRepositoryInterface $subject, CartInterface $cart): CartInterface
    {
        return $this->addAttribute($cart);
    }

    public function afterGetForCustomer(CartRepositoryInterface $subject, CartInterface $cart): CartInterface
    {
        return $this->addAttribute($cart);
    }

    public function afterGetActiveForCustomer(CartRepositoryInterface $subject, CartInterface $cart): CartInterface
    {
        return $this->addAttribute($cart);
    }

    private function addAttribute(CartInterface $cart): CartInterface
    {
        $extension = $cart->getExtensionAttributes() ?? $this->extensionFactory->create();
        $extension->setGiftWrap((bool)$cart->getData('gift_wrap'));
        $cart->setExtensionAttributes($extension);

        return $cart;
    }
}
