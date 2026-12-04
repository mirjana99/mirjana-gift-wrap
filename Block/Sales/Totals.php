<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Block\Sales;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\Element\Context;
use Mirjana\GiftWrap\Model\Config;

/**
 * Adds the gift wrap row to order, invoice and credit memo totals (admin, customer account, emails).
 */
class Totals extends AbstractBlock
{
    public const CODE = 'gift_wrap';

    public function __construct(
        Context $context,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($context, $data);
    }

    /**
     * Called by the parent totals block before it renders.
     */
    public function initTotals(): self
    {
        $parent = $this->getParentBlock();
        $source = $parent ? $parent->getSource() : null;
        if (!$source) {
            return $this;
        }

        $amount = (float)$source->getData('gift_wrap_amount');
        if ($amount <= 0) {
            return $this;
        }

        $parent->addTotal(
            new DataObject([
                'code' => self::CODE,
                'label' => $this->config->getLabel((int)$source->getStoreId()),
                'value' => $amount,
                'base_value' => (float)$source->getData('base_gift_wrap_amount'),
            ]),
            'shipping'
        );

        return $this;
    }
}
