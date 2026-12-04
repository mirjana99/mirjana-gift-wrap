<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Query\ResolverInterface;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;
use Mirjana\GiftWrap\Model\GiftWrapApplier;

class SetGiftWrapOnCart implements ResolverInterface
{
    public function __construct(
        private readonly GetCartForUser $getCartForUser,
        private readonly GiftWrapApplier $applier
    ) {
    }

    public function resolve(Field $field, $context, ResolveInfo $info, ?array $value = null, ?array $args = null)
    {
        $input = $args['input'] ?? [];
        $maskedCartId = trim((string)($input['cart_id'] ?? ''));
        if ($maskedCartId === '') {
            throw new GraphQlInputException(__('Required parameter "cart_id" is missing.'));
        }
        if (!isset($input['enabled']) || !is_bool($input['enabled'])) {
            throw new GraphQlInputException(__('Required parameter "enabled" is missing.'));
        }

        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        // Throws for carts that are inactive or belong to someone else.
        $cart = $this->getCartForUser->execute($maskedCartId, $context->getUserId(), $storeId);

        try {
            $this->applier->apply($cart, $input['enabled']);
        } catch (LocalizedException $e) {
            throw new GraphQlInputException(__($e->getMessage()), $e);
        }

        return ['cart' => ['model' => $cart]];
    }
}
