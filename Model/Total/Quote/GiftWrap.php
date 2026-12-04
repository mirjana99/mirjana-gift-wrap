<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Total\Quote;

use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Api\Data\ShippingAssignmentInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Model\Quote\Address\Total;
use Magento\Quote\Model\Quote\Address\Total\AbstractTotal;
use Mirjana\GiftWrap\Model\Config;
use Mirjana\GiftWrap\Model\Validator;

class GiftWrap extends AbstractTotal
{
    public const CODE = 'gift_wrap';

    public function __construct(
        private readonly Config $config,
        private readonly Validator $validator,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
        $this->setCode(self::CODE);
    }

    public function collect(Quote $quote, ShippingAssignmentInterface $shippingAssignment, Total $total)
    {
        parent::collect($quote, $shippingAssignment, $total);

        // Totals run per address; only the address that holds the items gets the fee.
        if (!$shippingAssignment->getItems() || !$this->shouldApply($quote)) {
            return $this;
        }

        $baseAmount = $this->config->getPrice((int)$quote->getStoreId());
        $amount = $this->priceCurrency->convertAndRound($baseAmount, $quote->getStore());

        $this->_setAmount($amount);
        $this->_setBaseAmount($baseAmount);

        return $this;
    }

    public function fetch(Quote $quote, Total $total)
    {
        // When totals are only read back (cart totals API), the amount exists as data, not as a collected amount.
        $amount = (float)$total->getData('gift_wrap_amount');
        if ($amount <= 0) {
            return [];
        }

        return [
            'code' => $this->getCode(),
            // TotalsConverter only keeps titles that are Phrase objects.
            'title' => __('%1', $this->config->getLabel((int)$quote->getStoreId())),
            'value' => $amount,
        ];
    }

    public function getLabel()
    {
        return __('Gift Wrapping');
    }

    private function shouldApply(Quote $quote): bool
    {
        return (bool)$quote->getData('gift_wrap') && $this->validator->isAvailable($quote);
    }
}
