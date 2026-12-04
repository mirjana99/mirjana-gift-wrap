<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Test\Unit\Model\Resolver;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Magento\Quote\Model\Quote;
use Magento\QuoteGraphQl\Model\Cart\GetCartForUser;
use Mirjana\GiftWrap\Model\GiftWrapApplier;
use Mirjana\GiftWrap\Model\Resolver\SetGiftWrapOnCart;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class SetGiftWrapOnCartTest extends TestCase
{
    private GetCartForUser&MockObject $getCartForUser;
    private GiftWrapApplier&MockObject $applier;
    private SetGiftWrapOnCart $resolver;

    protected function setUp(): void
    {
        $this->getCartForUser = $this->createMock(GetCartForUser::class);
        $this->applier = $this->createMock(GiftWrapApplier::class);
        $this->resolver = new SetGiftWrapOnCart($this->getCartForUser, $this->applier);
    }

    public function testMissingCartIdIsRejected(): void
    {
        $this->getCartForUser->expects($this->never())->method('execute');

        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('"cart_id" is missing');
        $this->resolve(['cart_id' => '  ', 'enabled' => true]);
    }

    public function testMissingEnabledIsRejected(): void
    {
        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('"enabled" is missing');
        $this->resolve(['cart_id' => 'abc']);
    }

    public function testCartIsLoadedForTheCurrentUserAndStore(): void
    {
        $quote = $this->createMock(Quote::class);
        $this->getCartForUser->expects($this->once())->method('execute')->with('abc', 7, 3)->willReturn($quote);
        $this->applier->expects($this->once())->method('apply')->with($quote, true);

        $result = $this->resolve(['cart_id' => 'abc', 'enabled' => true], 7);

        $this->assertSame($quote, $result['cart']['model']);
    }

    public function testBusinessErrorsBecomeInputErrors(): void
    {
        $this->getCartForUser->method('execute')->willReturn($this->createMock(Quote::class));
        $this->applier->method('apply')->willThrowException(new LocalizedException(__('The cart is empty.')));

        $this->expectException(GraphQlInputException::class);
        $this->expectExceptionMessage('The cart is empty.');
        $this->resolve(['cart_id' => 'abc', 'enabled' => true]);
    }

    private function resolve(array $input, ?int $userId = null): array
    {
        return $this->resolver->resolve(
            $this->createMock(Field::class),
            $this->context($userId),
            $this->createMock(ResolveInfo::class),
            null,
            ['input' => $input]
        );
    }

    private function context(?int $userId): object
    {
        $store = new class {
            public function getId(): int
            {
                return 3;
            }
        };
        $extension = new class($store) {
            public function __construct(private readonly object $store)
            {
            }

            public function getStore(): object
            {
                return $this->store;
            }
        };

        return new class($extension, $userId) {
            public function __construct(private readonly object $extension, private readonly ?int $userId)
            {
            }

            public function getExtensionAttributes(): object
            {
                return $this->extension;
            }

            public function getUserId(): ?int
            {
                return $this->userId;
            }
        };
    }
}
