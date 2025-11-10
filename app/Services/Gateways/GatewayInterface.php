<?php

namespace App\Services\Gateways;

use App\Models\Transaction;

interface GatewayInterface
{
    public function process(Transaction $transaction, array $payload);
}
