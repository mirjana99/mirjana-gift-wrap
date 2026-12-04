<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Pdf;

use Magento\Sales\Model\Order\Pdf\Total\DefaultTotal;
use Magento\Tax\Helper\Data as TaxHelper;
use Magento\Tax\Model\Calculation;
use Magento\Tax\Model\ResourceModel\Sales\Order\Tax\CollectionFactory;
use Mirjana\GiftWrap\Model\Config;

/**
 * PDF row that uses the label from the configuration instead of the fixed pdf.xml title.
 */
class GiftWrapTotal extends DefaultTotal
{
    public function __construct(
        TaxHelper $taxHelper,
        Calculation $taxCalculation,
        CollectionFactory $ordersFactory,
        private readonly Config $config,
        array $data = []
    ) {
        parent::__construct($taxHelper, $taxCalculation, $ordersFactory, $data);
    }

    /**
     * @return string
     */
    public function getTitle()
    {
        $order = $this->getOrder();
        return $order ? $this->config->getLabel((int)$order->getStoreId()) : (string)$this->getData('title');
    }
}
