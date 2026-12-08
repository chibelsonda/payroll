<?php

namespace App\Features\Billing\Services\Payments\PayMongo;

class PayMongoCardGateway extends BasePayMongoGateway
{
    protected function getPaymentMethodTypes(): array
    {
        return ['card'];
    }
}
