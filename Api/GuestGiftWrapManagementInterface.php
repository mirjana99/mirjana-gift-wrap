<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Api;

/**
 * Gift wrapping for guest carts, addressed by the masked cart ID.
 * @api
 */
interface GuestGiftWrapManagementInterface
{
    /**
     * @param string $cartId
     * @param bool $enabled
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function set(string $cartId, bool $enabled): bool;

    /**
     * @param string $cartId
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function get(string $cartId): bool;
}
