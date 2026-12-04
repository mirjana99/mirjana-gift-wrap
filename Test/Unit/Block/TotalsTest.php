<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Block;

use Magento\Framework\DataObject;
use Magento\Framework\View\Element\Context;
use Magento\Framework\View\LayoutInterface;
use Magento\Sales\Block\Order\Totals as ParentTotals;
use Mirjana\GiftWrap\Block\Sales\Totals;
use Mirjana\GiftWrap\Model\Config;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class TotalsTest extends TestCase
{
    private ParentTotals&MockObject $parent;
    private Totals $block;

    protected function setUp(): void
    {
        $this->parent = $this->createMock(ParentTotals::class);

        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getParentName')->willReturn('order_totals');
        $layout->method('getBlock')->with('order_totals')->willReturn($this->parent);

        $context = $this->createMock(Context::class);
        $context->method('getLayout')->willReturn($layout);

        $config = $this->createMock(Config::class);
        $config->method('getLabel')->willReturn('Gift Wrapping');

        $this->block = new Totals($context, $config);
        $this->block->setNameInLayout('mirjana_gift_wrap_order_totals');
    }

    public function testAddsRowAfterShipping(): void
    {
        $this->parent->method('getSource')->willReturn(new DataObject([
            'gift_wrap_amount' => 10.0,
            'base_gift_wrap_amount' => 5.0,
            'store_id' => 1,
        ]));

        $this->parent->expects($this->once())->method('addTotal')->with(
            $this->callback(fn (DataObject $total) => $total->getData() === [
                'code' => 'gift_wrap',
                'label' => 'Gift Wrapping',
                'value' => 10.0,
                'base_value' => 5.0,
            ]),
            'shipping'
        );

        $this->block->initTotals();
    }

    public function testNoRowWithoutGiftWrap(): void
    {
        $this->parent->method('getSource')->willReturn(new DataObject(['gift_wrap_amount' => null]));
        $this->parent->expects($this->never())->method('addTotal');

        $this->block->initTotals();
    }
}
