<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Checkout;

use Magento\Checkout\Model\ConfigProviderInterface;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Mirjana\GiftWrap\Model\Config;
use Mirjana\GiftWrap\Model\Validator;

/**
 * Initial gift wrap state for the Luma checkout (window.checkoutConfig.giftWrap).
 */
class ConfigProvider implements ConfigProviderInterface
{
    public function __construct(
        private readonly CheckoutSession $checkoutSession,
        private readonly Config $config,
        private readonly Validator $validator,
        private readonly PriceCurrencyInterface $priceCurrency
    ) {
    }

    public function getConfig(): array
    {
        $quote = $this->checkoutSession->getQuote();
        $storeId = (int)$quote->getStoreId();

        return [
            'giftWrap' => [
                'available' => $this->validator->isAvailable($quote),
                'selected' => (bool)$quote->getData('gift_wrap'),
                'label' => $this->config->getLabel($storeId),
                'price' => (float)$this->priceCurrency->convertAndRound(
                    $this->config->getPrice($storeId),
                    $quote->getStore()
                ),
            ],
        ];
    }
}
