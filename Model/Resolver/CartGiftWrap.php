<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote;
use Mirjana\GiftWrap\Model\Config;
use Mirjana\GiftWrap\Model\Validator;

class CartGiftWrap implements ResolverInterface
{
    public function __construct(
        private readonly Config $config,
        private readonly Validator $validator,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model']) || !$value['model'] instanceof Quote) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var Quote $quote */
        $quote = $value['model'];
        $storeId = (int)$quote->getStoreId();
        if (!$this->config->isEnabled($storeId)) {
            return null;
        }

        $currency = (string)$quote->getData('quote_currency_code');
        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();

        return [
            'available' => $this->validator->isAvailable($quote),
            'selected' => (bool)$quote->getData('gift_wrap'),
            'label' => $this->config->getLabel($storeId),
            'price' => [
                'value' => $this->priceCurrency->convertAndRound($this->config->getPrice($storeId), $quote->getStore()),
                'currency' => $currency,
            ],
            'amount' => [
                'value' => (float)$address->getData('gift_wrap_amount'),
                'currency' => $currency,
            ],
        ];
    }
}
