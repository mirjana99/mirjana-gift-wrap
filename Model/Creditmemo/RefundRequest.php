<?php
declare(strict_types=1);

namespace Mirjana\GiftWrap\Model\Creditmemo;

/**
 * Holds the gift wrap amount an admin typed on the credit memo form until totals are collected.
 */
class RefundRequest
{
    private ?float $baseAmount = null;

    public function set(?float $baseAmount): void
    {
        $this->baseAmount = $baseAmount === null ? null : max(0.0, $baseAmount);
    }

    /**
     * Null means "refund whatever is still refundable".
     */
    public function get(): ?float
    {
        return $this->baseAmount;
    }
}
