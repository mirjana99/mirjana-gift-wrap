<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Model\Quote;

class Validator
{
    public function __construct(
        private readonly Config $config
    ) {
    }

    /**
     * Whether gift wrap can be added to this cart right now.
     */
    public function isAvailable(Quote $quote): bool
    {
        return $this->config->isEnabled((int)$quote->getStoreId())
            && (int)$quote->getData('items_count') > 0
            && !$quote->isVirtual();
    }

    /**
     * @throws LocalizedException
     */
    public function validate(Quote $quote, bool $enabled): void
    {
        // Removing is always allowed, so a cart never gets stuck with a fee.
        if (!$enabled) {
            return;
        }
        if (!$this->config->isEnabled((int)$quote->getStoreId())) {
            throw new LocalizedException(__('Gift wrapping is not available.'));
        }
        if ((int)$quote->getData('items_count') === 0) {
            throw new LocalizedException(__('The cart is empty.'));
        }
        if ($quote->isVirtual()) {
            throw new LocalizedException(__('Gift wrapping is only available for orders that are shipped.'));
        }
    }
}
