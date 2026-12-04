<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Api;

use Magento\Catalog\Test\Fixture\Product as ProductFixture;
use Magento\Catalog\Test\Fixture\Virtual as VirtualProductFixture;
use Magento\Checkout\Test\Fixture\SetBillingAddress;
use Magento\Checkout\Test\Fixture\SetDeliveryMethod;
use Magento\Checkout\Test\Fixture\SetPaymentMethod;
use Magento\Checkout\Test\Fixture\SetShippingAddress;
use Magento\Customer\Test\Fixture\Customer as CustomerFixture;
use Magento\Integration\Api\CustomerTokenServiceInterface;
use Magento\Quote\Test\Fixture\AddProductToCart;
use Magento\Quote\Test\Fixture\CustomerCart;
use Magento\Quote\Test\Fixture\GuestCart;
use Magento\Quote\Test\Fixture\QuoteIdMask;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorage;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Helper\Bootstrap;
use Magento\TestFramework\TestCase\GraphQlAbstract;

/**
 * End-to-end tests for setGiftWrapOnCart and the gift wrap fields on Cart and CustomerOrder.
 */
#[
    Config('sales/gift_wrap/enabled', 1),
    Config('sales/gift_wrap/price', 5),
    Config('sales/gift_wrap/label', 'Gift Wrapping'),
    DataFixture(ProductFixture::class, as: 'product'),
]
class GiftWrapGraphQlTest extends GraphQlAbstract
{
    private DataFixtureStorage $fixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixtures = DataFixtureStorageManager::getStorage();
    }

    #[
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$', 'qty' => 2]),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testGuestCanAddAndRemoveGiftWrap(): void
    {
        $cartId = $this->fixtures->get('mask')->getMaskedId();

        $cart = $this->setGiftWrap($cartId, true);
        $this->assertTrue($cart['gift_wrap']['available']);
        $this->assertTrue($cart['gift_wrap']['selected']);
        $this->assertSame('Gift Wrapping', $cart['gift_wrap']['label']);
        $this->assertEquals(5, $cart['gift_wrap']['amount']['value']);
        $this->assertEquals(5, $cart['prices']['gift_wrap']['value']);

        $cart = $this->setGiftWrap($cartId, false);
        $this->assertFalse($cart['gift_wrap']['selected']);
        $this->assertEquals(0, $cart['gift_wrap']['amount']['value']);
        $this->assertNull($cart['prices']['gift_wrap']);
    }

    #[
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testEmptyCartIsRejected(): void
    {
        $this->expectExceptionMessage('The cart is empty.');
        $this->setGiftWrap($this->fixtures->get('mask')->getMaskedId(), true);
    }

    #[
        DataFixture(VirtualProductFixture::class, as: 'virtual'),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$virtual.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testVirtualCartIsRejected(): void
    {
        $this->expectExceptionMessage('Gift wrapping is only available for orders that are shipped.');
        $this->setGiftWrap($this->fixtures->get('mask')->getMaskedId(), true);
    }

    #[
        Config('sales/gift_wrap/enabled', 0),
        DataFixture(GuestCart::class, as: 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testDisabledFeatureIsRejected(): void
    {
        $this->expectExceptionMessage('Gift wrapping is not available.');
        $this->setGiftWrap($this->fixtures->get('mask')->getMaskedId(), true);
    }

    #[
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testGuestCannotChangeCustomerCart(): void
    {
        $this->expectExceptionMessage('The current user cannot perform operations on cart');
        $this->setGiftWrap($this->fixtures->get('mask')->getMaskedId(), true);
    }

    #[
        DataFixture(CustomerFixture::class, as: 'customer'),
        DataFixture(CustomerCart::class, ['customer_id' => '$customer.id$'], 'cart'),
        DataFixture(AddProductToCart::class, ['cart_id' => '$cart.id$', 'product_id' => '$product.id$']),
        DataFixture(SetBillingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetShippingAddress::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetDeliveryMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(SetPaymentMethod::class, ['cart_id' => '$cart.id$']),
        DataFixture(QuoteIdMask::class, ['cart_id' => '$cart.id$'], 'mask'),
    ]
    public function testCustomerOrderKeepsGiftWrap(): void
    {
        $cartId = $this->fixtures->get('mask')->getMaskedId();
        $headers = $this->customerHeaders($this->fixtures->get('customer')->getEmail());

        $this->setGiftWrap($cartId, true, $headers);

        $number = $this->graphQlMutation(
            'mutation($cartId: String!) { placeOrder(input: { cart_id: $cartId }) { orderV2 { number } } }',
            ['cartId' => $cartId],
            '',
            $headers
        )['placeOrder']['orderV2']['number'];

        $orders = $this->graphQlQuery(
            'query($number: String!) {
                customer { orders(filter: { number: { eq: $number } }) { items { number gift_wrap { value } } } }
            }',
            ['number' => $number],
            '',
            $headers
        )['customer']['orders']['items'];

        $this->assertCount(1, $orders);
        $this->assertEquals(5, $orders[0]['gift_wrap']['value']);
    }

    private function setGiftWrap(string $cartId, bool $enabled, array $headers = []): array
    {
        return $this->graphQlMutation(
            'mutation($cartId: String!, $enabled: Boolean!) {
                setGiftWrapOnCart(input: { cart_id: $cartId, enabled: $enabled }) {
                    cart {
                        gift_wrap { available selected label amount { value } }
                        prices { gift_wrap { value } }
                    }
                }
            }',
            ['cartId' => $cartId, 'enabled' => $enabled],
            '',
            $headers
        )['setGiftWrapOnCart']['cart'];
    }

    private function customerHeaders(string $email): array
    {
        $token = Bootstrap::getObjectManager()
            ->get(CustomerTokenServiceInterface::class)
            ->createCustomerAccessToken($email, 'password');

        return ['Authorization' => 'Bearer ' . $token];
    }
}
