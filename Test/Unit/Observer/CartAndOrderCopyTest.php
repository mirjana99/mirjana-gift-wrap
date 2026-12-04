<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Observer;

use Magento\Framework\DataObject;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Mirjana\GiftWrap\Observer\CopyGiftWrapToQuote;
use Mirjana\GiftWrap\Observer\KeepGiftWrapOnCartMerge;
use PHPUnit\Framework\TestCase;

class CartAndOrderCopyTest extends TestCase
{
    public function testGuestChoiceSurvivesLoginMerge(): void
    {
        $customerCart = new DataObject(['gift_wrap' => 0]);
        $guestCart = new DataObject(['gift_wrap' => 1]);

        (new KeepGiftWrapOnCartMerge())->execute($this->observer(['quote' => $customerCart, 'source' => $guestCart]));

        $this->assertSame(1, $customerCart->getData('gift_wrap'));
    }

    public function testMergeNeverRemovesTheCustomersChoice(): void
    {
        $customerCart = new DataObject(['gift_wrap' => 1]);
        $guestCart = new DataObject(['gift_wrap' => 0]);

        (new KeepGiftWrapOnCartMerge())->execute($this->observer(['quote' => $customerCart, 'source' => $guestCart]));

        $this->assertSame(1, $customerCart->getData('gift_wrap'));
    }

    public function testReorderKeepsGiftWrap(): void
    {
        $quote = new DataObject();

        (new CopyGiftWrapToQuote())->execute(
            $this->observer(['order' => new DataObject(['gift_wrap_amount' => '5.0000']), 'quote' => $quote])
        );

        $this->assertSame(1, $quote->getData('gift_wrap'));
    }

    public function testReorderOfPlainOrderAddsNothing(): void
    {
        $quote = new DataObject();

        (new CopyGiftWrapToQuote())->execute(
            $this->observer(['order' => new DataObject(['gift_wrap_amount' => null]), 'quote' => $quote])
        );

        $this->assertNull($quote->getData('gift_wrap'));
    }

    private function observer(array $data): Observer
    {
        return new Observer(['event' => new Event($data)]);
    }
}
