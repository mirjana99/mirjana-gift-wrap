<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Sales\Api\Data\OrderInterface;

class OrderGiftWrap implements ResolverInterface
{
    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        if (!isset($value['model']) || !$value['model'] instanceof OrderInterface) {
            throw new LocalizedException(__('"model" value should be specified'));
        }

        /** @var \Magento\Sales\Model\Order $order */
        $order = $value['model'];
        $amount = (float)$order->getData('gift_wrap_amount');

        return $amount > 0 ? ['value' => $amount, 'currency' => $order->getOrderCurrencyCode()] : null;
    }
}
