<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const XML_PATH = 'sales/gift_wrap/';

    public function __construct(
        private readonly ScopeConfigInterface $scopeConfig
    ) {
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->scopeConfig->isSetFlag(self::XML_PATH . 'enabled', ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * Price in the base currency.
     */
    public function getPrice(?int $storeId = null): float
    {
        $price = (float)$this->scopeConfig->getValue(self::XML_PATH . 'price', ScopeInterface::SCOPE_STORE, $storeId);
        return max(0.0, $price);
    }

    public function getLabel(?int $storeId = null): string
    {
        $label = trim((string)$this->scopeConfig->getValue(
            self::XML_PATH . 'label',
            ScopeInterface::SCOPE_STORE,
            $storeId
        ));
        return $label !== '' ? $label : (string)__('Gift Wrapping');
    }
}
