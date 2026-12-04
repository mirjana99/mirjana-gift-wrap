<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Block\Adminhtml\Order\Create;

use Magento\Backend\Block\Template\Context;
use Magento\Backend\Model\Session\Quote as QuoteSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Sales\Block\Adminhtml\Order\Create\AbstractCreate;
use Magento\Sales\Model\AdminOrder\Create;
use Mirjana\GiftWrap\Model\Config;
use Mirjana\GiftWrap\Model\Validator;

/**
 * Gift wrap checkbox under the shipping methods on the admin "Create New Order" page.
 */
class GiftWrap extends AbstractCreate
{
    public function __construct(
        Context $context,
        QuoteSession $sessionQuote,
        Create $orderCreate,
        PriceCurrencyInterface $priceCurrency,
        private readonly Config $giftWrapConfig,
        private readonly Validator $giftWrapValidator,
        array $data = []
    ) {
        parent::__construct($context, $sessionQuote, $orderCreate, $priceCurrency, $data);
    }

    public function isAvailable(): bool
    {
        return $this->giftWrapValidator->isAvailable($this->getQuote());
    }

    public function isSelected(): bool
    {
        return (bool)$this->getQuote()->getData('gift_wrap');
    }

    public function getLabel(): string
    {
        return $this->giftWrapConfig->getLabel((int)$this->getQuote()->getStoreId());
    }

    /**
     * Price in the order currency, formatted.
     */
    public function getFormattedPrice(): string
    {
        $quote = $this->getQuote();
        return $this->priceCurrency->convertAndFormat(
            $this->giftWrapConfig->getPrice((int)$quote->getStoreId()),
            false,
            PriceCurrencyInterface::DEFAULT_PRECISION,
            $quote->getStore(),
            $quote->getQuoteCurrencyCode()
        );
    }
}
