<?php

namespace App\Services\Account;


use App\Enums\OrderStatusEnum;

interface AccountRepository
{
    /**
     * @param string $orderId
     * @return bool
     */
    public function createAccount(string $orderId):bool;

    /**
     * @param string $orderId
     * @param OrderStatusEnum $statusEnum
     * @return bool
     */
    public function changeOrderStatus(string $orderId, OrderStatusEnum $statusEnum): bool;
}
