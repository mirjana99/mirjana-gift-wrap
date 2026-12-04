# Changelog

## Unreleased

### Added

- Gift wrap fee as a quote total, copied to the order, invoice and credit memo.
- Admin configuration for enabling it, the price and the label.
- REST endpoints for customer and guest carts.
- GraphQL `setGiftWrapOnCart` mutation, `Cart.gift_wrap`, `CartPrices.gift_wrap` and `CustomerOrder.gift_wrap`.
- Gift Wrapping row in admin, customer account, print, email and PDF totals.
- Luma checkout checkbox and a Gift Wrapping row in the cart and checkout order summary.
- Gift wrap checkbox on the admin Create New Order page.
- Refund Gift Wrapping field on the admin credit memo page for partial refunds.
- Unit tests and GraphQL API-functional tests.

### Fixed

- Gift wrap was lost when a guest cart was merged into the customer cart on login.
- Gift wrap was lost on admin Reorder and Edit Order.
- The PDF row used the fixed title instead of the configured label.
- The first credit memo always refunded the whole fee.
