<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Model;

use Magento\Framework\Exception\LocalizedException;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Mirjana\GiftWrap\Model\GiftWrapApplier;
use Mirjana\GiftWrap\Model\Validator;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class GiftWrapApplierTest extends TestCase
{
    private Validator&MockObject $validator;
    private CartRepositoryInterface&MockObject $cartRepository;
    private GiftWrapApplier $applier;

    protected function setUp(): void
    {
        $this->validator = $this->createMock(Validator::class);
        $this->cartRepository = $this->createMock(CartRepositoryInterface::class);
        $this->applier = new GiftWrapApplier($this->validator, $this->cartRepository);
    }

    public function testSetsFlagRecollectsAndSaves(): void
    {
        $quote = $this->createMock(Quote::class);
        $quote->expects($this->once())->method('setData')->with('gift_wrap', 1);
        $quote->expects($this->once())->method('collectTotals');
        $this->cartRepository->expects($this->once())->method('save')->with($quote);

        $this->applier->apply($quote, true);
    }

    public function testRemovingClearsTheFlag(): void
    {
        $quote = $this->createMock(Quote::class);
        $quote->expects($this->once())->method('setData')->with('gift_wrap', 0);
        $this->cartRepository->expects($this->once())->method('save');

        $this->applier->apply($quote, false);
    }

    public function testInvalidRequestChangesNothing(): void
    {
        $quote = $this->createMock(Quote::class);
        $this->validator->method('validate')->willThrowException(new LocalizedException(__('The cart is empty.')));
        $quote->expects($this->never())->method('setData');
        $this->cartRepository->expects($this->never())->method('save');

        $this->expectException(LocalizedException::class);
        $this->applier->apply($quote, true);
    }
}
