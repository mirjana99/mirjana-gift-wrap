# Gift Wrap for Magento 2

Order gift wrapping for Magento 2 Open Source. The customer can ask for the whole order to be gift wrapped, and a fixed fee is added to the cart totals. The fee is carried to the order, the invoice and the credit memo, and it is available over REST and GraphQL.

Adobe Commerce ships its own gift wrapping. Magento Open Source does not, which is the gap this module fills.

## Status

- Phase 1: totals, quote-to-order transfer, service contracts, REST and GraphQL.
- Phase 2: a "Gift Wrapping" row in every order, invoice and credit memo total: admin pages, customer account and guest order pages, printouts, sales emails and PDFs.
- Phase 3: a "Gift wrap my order" checkbox in the Luma checkout and a totals row in the cart and the order summary.
- Fixes: the choice survives login (cart merge), reorder and order edit; a checkbox on the admin order create page; partial refunds; the PDF uses the configured label.
- Next: free gift wrapping through Cart Price Rules.

## Requirements

- Magento Open Source or Adobe Commerce 2.4.7 or 2.4.8
- PHP 8.2, 8.3 or 8.4

## Installation

```bash
composer config repositories.gift-wrap vcs https://github.com/mirjana99/mirjana-gift-wrap
composer require mirjana/module-gift-wrap
bin/magento module:enable Mirjana_GiftWrap
bin/magento setup:upgrade
```

Or copy the repository to `app/code/Mirjana/GiftWrap` and run the last two commands.

## Configuration

**Stores > Configuration > Sales > Sales > Gift Wrap**

| Setting | Default | Scope |
| --- | --- | --- |
| Enabled | No | Store view |
| Price | 5 | Website, in the base currency |
| Label | Gift Wrapping | Store view |

## How it works

| Step | Where |
| --- | --- |
| The customer's choice is saved on the cart | `quote.gift_wrap` |
| A quote total collector adds the fee | `Model/Total/Quote/GiftWrap.php`, sort order 480 |
| The fee is stored on the address that holds the items | `quote_address.gift_wrap_amount` |
| It is copied to the order when the order is placed | `sales_model_service_quote_submit_before` observer |
| The first invoice charges it | `Model/Total/Invoice` |
| Credit memos refund what was invoiced and not yet refunded | `Model/Total/Creditmemo` |

Both currencies are stored (`gift_wrap_amount` and `base_gift_wrap_amount`). The price is set in the base currency and converted to the cart currency.

The fee is only applied when the cart has items and at least one of them is shipped. If the cart later becomes empty or virtual-only, the fee drops out on the next totals collection.

## Admin

- **Create New Order:** a "Gift wrap this order" checkbox under the shipping methods. Ticking it reloads the shipping method and totals blocks.
- **Reorder and Edit:** an order that was gift wrapped starts with the checkbox ticked.
- **New credit memo:** a "Refund Gift Wrapping" field next to "Refund Shipping", in the base currency. It defaults to the amount still refundable; change it and click "Update Totals". Larger values are capped.

## Cart merge

When a guest logs in, Magento merges the guest cart into the customer cart. The guest's gift wrap choice is kept (`sales_quote_merge_after`). A customer's own choice is never removed by the merge.

## Where the fee is shown

| Place | Order | Invoice | Credit memo |
| --- | --- | --- | --- |
| Admin pages | Yes | Yes | Yes |
| Customer account and guest order pages | Yes | Yes | Yes |
| Print pages | Yes | Yes | Yes |
| Sales emails | Yes | Yes | Yes |
| PDF | n/a | Yes | Yes |

The row sits right after shipping and only appears when the fee is above zero. `Block/Sales/Totals.php` adds it to each core totals block through layout.

## Luma storefront

- **Checkout, shipping step:** a "Gift wrap my order (+$5.00)" checkbox under the shipping methods. It is hidden when the feature is off or the cart has nothing to ship.
- Ticking it calls the REST endpoint (`/carts/mine/gift-wrap` for customers, `/guest-carts/:cartId/gift-wrap` for guests) and reloads the totals. If the request fails, the error is shown and the checkbox goes back.
- **Cart page and order summary:** a "Gift Wrapping" row after shipping, shown only when the fee applies.
- The initial state comes from `window.checkoutConfig.giftWrap`, built by `Model/Checkout/ConfigProvider.php`.

## REST API

```http
PUT /V1/carts/mine/gift-wrap
Authorization: Bearer <customer token>

{"enabled": true}
```

```http
PUT /V1/guest-carts/{maskedCartId}/gift-wrap

{"enabled": true}
```

`GET` on the same URLs returns whether gift wrap is selected. The cart also gets a `gift_wrap` extension attribute, and orders get `gift_wrap_amount` and `base_gift_wrap_amount`.

## GraphQL

```graphql
mutation {
  setGiftWrapOnCart(input: { cart_id: "<masked cart id>", enabled: true }) {
    cart {
      gift_wrap {
        available
        selected
        label
        price { value currency }
        amount { value currency }
      }
      prices {
        gift_wrap { value currency }
        grand_total { value currency }
      }
    }
  }
}
```

Guests send only the masked cart ID. Customers also send their token, and a customer cannot change another customer's cart (the standard `GetCartForUser` check).

Errors come back as `graphql-input` with one of these messages:

- `Gift wrapping is not available.` (the feature is disabled)
- `The cart is empty.`
- `Gift wrapping is only available for orders that are shipped.`

Removing gift wrap is always allowed, so a cart can never get stuck with the fee.

Past orders show the fee in `customer { orders { items { gift_wrap { value currency } } } }`.

## Tests

```bash
composer install
vendor/bin/phpunit
```

Unit tests cover the quote, invoice and credit memo totals (including partial refunds), the validator, the shared applier, the GraphQL mutation, the observers (order copy, cart merge, reorder, admin order create), the refund amount plugin, the totals row block and the checkout config provider.

API-functional tests (`Test/Api`) run against a Magento install with the standard GraphQL test setup:

```bash
cp -r app/code/Mirjana/GiftWrap/Test/Api dev/tests/api-functional/testsuite/Mirjana/GiftWrap
cd dev/tests/api-functional
../../../vendor/bin/phpunit --configuration phpunit_graphql.xml testsuite/Mirjana/GiftWrap
```

They cover guest add and remove, empty, virtual and disabled cases, another customer's cart, and a placed order that keeps the fee.

## Known limitations

- The fee is per order, not per item.
- The fee is not taxed.
- Multi-address checkout adds the fee once per shipping address.

## Roadmap

- Free gift wrapping as a Cart Price Rule action
- A checkbox on the cart page
- Per-item wrapping and a taxable fee

## License

MIT
