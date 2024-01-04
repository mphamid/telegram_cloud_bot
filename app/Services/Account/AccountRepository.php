<?php

namespace App\Services\Account;

use App\Enums\OrderStatusEnum;
use App\Models\Account;
use App\Services\Server\ServerException;

interface AccountRepository
{
    /**
     * @param string $orderId
     * @return Account|null
     * @throws AccountException
     * @throws ServerException
     */
    public function createAccount(string $orderId): ?Account;

    public function changeOrderStatus(string $orderId, OrderStatusEnum $statusEnum): bool;

    /**
* @param string $accountId
* @return bool
     */
    public function getBandwidth(string $accountId): bool;
}
