<?php

namespace App\Features\Billing\Services\Payments\DTOs;

class PaymentGatewayRefundResponse
{
    public function __construct(
        public readonly string $referenceId,
        public readonly string $status = 'refunded',
        public readonly array $metadata = [],
    ) {}
}
