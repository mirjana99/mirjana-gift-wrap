<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Api;

/**
 * Adds or removes gift wrapping on a cart.
 * @api
 */
interface GiftWrapManagementInterface
{
    /**
     * @param int $cartId
     * @param bool $enabled
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function set(int $cartId, bool $enabled): bool;

    /**
     * @param int $cartId
     * @return bool
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function get(int $cartId): bool;
}
