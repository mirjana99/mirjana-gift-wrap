<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model;

use Magento\Quote\Model\MaskedQuoteIdToQuoteIdInterface;
use Mirjana\GiftWrap\Api\GiftWrapManagementInterface;
use Mirjana\GiftWrap\Api\GuestGiftWrapManagementInterface;

class GuestGiftWrapManagement implements GuestGiftWrapManagementInterface
{
    public function __construct(
        private readonly MaskedQuoteIdToQuoteIdInterface $maskedQuoteIdToQuoteId,
        private readonly GiftWrapManagementInterface $giftWrapManagement
    ) {
    }

    public function set(string $cartId, bool $enabled): bool
    {
        return $this->giftWrapManagement->set($this->maskedQuoteIdToQuoteId->execute($cartId), $enabled);
    }

    public function get(string $cartId): bool
    {
        return $this->giftWrapManagement->get($this->maskedQuoteIdToQuoteId->execute($cartId));
    }
}
