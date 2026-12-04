<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model;

use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Mirjana\GiftWrap\Api\GiftWrapManagementInterface;

class GiftWrapManagement implements GiftWrapManagementInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly GiftWrapApplier $applier
    ) {
    }

    public function set(int $cartId, bool $enabled): bool
    {
        /** @var Quote $quote */
        $quote = $this->cartRepository->getActive($cartId);
        $this->applier->apply($quote, $enabled);

        return $enabled;
    }

    public function get(int $cartId): bool
    {
        return (bool)$this->cartRepository->getActive($cartId)->getData('gift_wrap');
    }
}
