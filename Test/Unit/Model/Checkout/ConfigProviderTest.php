<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Model\Checkout;

use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Quote\Model\Quote;
use Mirjana\GiftWrap\Model\Checkout\ConfigProvider;
use Mirjana\GiftWrap\Model\Config;
use Mirjana\GiftWrap\Model\Validator;
use PHPUnit\Framework\TestCase;

class ConfigProviderTest extends TestCase
{
    public function testExposesStateForTheCheckout(): void
    {
        $quote = $this->createMock(Quote::class);
        $quote->method('getStoreId')->willReturn(1);
        $quote->method('getData')->willReturnMap([['gift_wrap', null, 1]]);

        $session = $this->createMock(CheckoutSession::class);
        $session->method('getQuote')->willReturn($quote);

        $config = $this->createMock(Config::class);
        $config->method('getPrice')->willReturn(5.0);
        $config->method('getLabel')->willReturn('Gift Wrapping');

        $validator = $this->createMock(Validator::class);
        $validator->method('isAvailable')->willReturn(true);

        $priceCurrency = $this->createMock(PriceCurrencyInterface::class);
        $priceCurrency->method('convertAndRound')->willReturn(10.0);

        $provider = new ConfigProvider($session, $config, $validator, $priceCurrency);

        $this->assertSame(
            ['giftWrap' => ['available' => true, 'selected' => true, 'label' => 'Gift Wrapping', 'price' => 10.0]],
            $provider->getConfig()
        );
    }
}
