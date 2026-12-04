<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Model\Quote;

class CartPricesGiftWrap implements ResolverInterface
{
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model']) || !$value['model'] instanceof Quote) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var Quote $quote */
        $quote = $value['model'];
        // CartPrices has just recollected totals, so the address holds the current amount.
        $address = $quote->isVirtual() ? $quote->getBillingAddress() : $quote->getShippingAddress();
        $amount = (float)$address->getData('gift_wrap_amount');

        return $amount > 0 ? ['value' => $amount, 'currency' => (string)$quote->getData('quote_currency_code')] : null;
    }
}
