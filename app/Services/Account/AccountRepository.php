<?php

namespace App\Services\Account;

use App\Enums\OrderStatusEnum;

interface AccountRepository
{
    public function createAccount(string $orderId): bool;

    public function changeOrderStatus(string $orderId, OrderStatusEnum $statusEnum): bool;
}
