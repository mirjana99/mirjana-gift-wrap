<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Plugin;

use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Creditmemo;
use Magento\Sales\Model\Order\CreditmemoFactory;
use Mirjana\GiftWrap\Model\Creditmemo\RefundRequest;
use Mirjana\GiftWrap\Plugin\CaptureGiftWrapRefund;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CaptureGiftWrapRefundTest extends TestCase
{
    #[DataProvider('values')]
    public function testReadsTheFormValue(array $data, ?float $expected): void
    {
        $request = new RefundRequest();
        $plugin = new CaptureGiftWrapRefund($request);

        $plugin->beforeCreateByOrder(
            $this->createMock(CreditmemoFactory::class),
            $this->createMock(Order::class),
            $data
        );

        $this->assertSame($expected, $request->get());
    }

    public static function values(): array
    {
        return [
            'not on the form' => [[], null],
            'empty field' => [['gift_wrap_amount' => ''], null],
            'amount' => [['gift_wrap_amount' => '2.50'], 2.5],
            'comma decimal' => [['gift_wrap_amount' => '2,50'], 2.5],
            'negative' => [['gift_wrap_amount' => '-3'], 0.0],
            'text' => [['gift_wrap_amount' => 'abc'], null],
        ];
    }

    public function testValueIsClearedAfterTheCreditmemoIsBuilt(): void
    {
        $request = new RefundRequest();
        $request->set(2.0);
        $creditmemo = $this->createMock(Creditmemo::class);

        $result = (new CaptureGiftWrapRefund($request))
            ->afterCreateByOrder($this->createMock(CreditmemoFactory::class), $creditmemo);

        $this->assertSame($creditmemo, $result);
        $this->assertNull($request->get());
    }
}
