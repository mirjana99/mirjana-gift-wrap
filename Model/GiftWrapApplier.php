<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;

/**
 * Shared by REST and GraphQL, so both follow the same rules.
 */
class GiftWrapApplier
{
    public function __construct(
        private readonly Validator $validator,
        private readonly CartRepositoryInterface $cartRepository
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function apply(Quote $quote, bool $enabled): void
    {
        $this->validator->validate($quote, $enabled);

        $quote->setData('gift_wrap', $enabled ? 1 : 0);
        $quote->collectTotals();
        $this->cartRepository->save($quote);
    }
}
