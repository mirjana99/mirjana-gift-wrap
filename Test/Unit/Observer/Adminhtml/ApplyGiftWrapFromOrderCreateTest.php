<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Observer\Adminhtml;

use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use Magento\Quote\Model\Quote;
use Magento\Sales\Model\AdminOrder\Create;
use Mirjana\GiftWrap\Model\Validator;
use Mirjana\GiftWrap\Observer\Adminhtml\ApplyGiftWrapFromOrderCreate;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class ApplyGiftWrapFromOrderCreateTest extends TestCase
{
    private Validator&MockObject $validator;
    private Quote&MockObject $quote;
    private Create&MockObject $orderCreate;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(Validator::class);
        $this->quote = $this->createMock(Quote::class);
        $this->orderCreate = $this->createMock(Create::class);
        $this->orderCreate->method('getQuote')->willReturn($this->quote);
    }

    public function testTickingTheCheckboxAddsGiftWrap(): void
    {
        $this->validator->method('isAvailable')->willReturn(true);
        $this->quote->expects($this->once())->method('setData')->with('gift_wrap', 1);
        $this->orderCreate->expects($this->once())->method('setRecollect')->with(true);

        $this->dispatch(['order' => ['gift_wrap' => '1']]);
    }

    public function testUntickingRemovesIt(): void
    {
        $this->quote->expects($this->once())->method('setData')->with('gift_wrap', 0);

        $this->dispatch(['order' => ['gift_wrap' => '0']]);
    }

    public function testUnavailableCartIsNotWrapped(): void
    {
        $this->validator->method('isAvailable')->willReturn(false);
        $this->quote->expects($this->once())->method('setData')->with('gift_wrap', 0);

        $this->dispatch(['order' => ['gift_wrap' => '1']]);
    }

    public function testOtherRequestsLeaveTheCartAlone(): void
    {
        $this->quote->expects($this->never())->method('setData');
        $this->orderCreate->expects($this->never())->method('setRecollect');

        $this->dispatch(['order' => ['shipping_method' => 'flatrate_flatrate']]);
    }

    private function dispatch(array $request): void
    {
        $event = new Event(['request' => $request, 'order_create_model' => $this->orderCreate]);
        (new ApplyGiftWrapFromOrderCreate($this->validator))->execute(new Observer(['event' => $event]));
    }
}
