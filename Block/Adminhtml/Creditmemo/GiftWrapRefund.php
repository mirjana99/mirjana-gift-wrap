<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Block\Adminhtml\Creditmemo;

use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\DataObject;
use Magento\Sales\Model\Order\Creditmemo;
use Mirjana\GiftWrap\Model\Config;

/**
 * Editable "Refund Gift Wrapping" field on the new credit memo page, next to "Refund Shipping".
 */
class GiftWrapRefund extends Template
{
    public function __construct(
        Context $context,
        private readonly Config $giftWrapConfig,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    public function initTotals(): self
    {
        $parent = $this->getParentBlock();
        $creditmemo = $parent ? $parent->getSource() : null;
        if (!$creditmemo instanceof Creditmemo
            || (float)$creditmemo->getOrder()->getData('base_gift_wrap_amount') <= 0
        ) {
            return $this;
        }

        $parent->addTotalBefore(
            new DataObject(['code' => 'gift_wrap', 'block_name' => $this->getNameInLayout()]),
            'grand_total'
        );

        return $this;
    }

    public function getCreditmemo(): ?Creditmemo
    {
        $parent = $this->getParentBlock();
        $source = $parent ? $parent->getSource() : null;
        return $source instanceof Creditmemo ? $source : null;
    }

    public function getFieldLabel(): string
    {
        $creditmemo = $this->getCreditmemo();
        $label = $this->giftWrapConfig->getLabel($creditmemo ? (int)$creditmemo->getStoreId() : null);

        return (string)__('Refund %1', $label);
    }

    /**
     * Amount in the base currency, like the "Refund Shipping" field.
     */
    public function getValue(): string
    {
        $creditmemo = $this->getCreditmemo();
        return number_format((float)($creditmemo?->getData('base_gift_wrap_amount')), 2, '.', '');
    }
}
