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

    /**
     * @param string $orderId
     * @param OrderStatusEnum $statusEnum
     * @return bool
     */
    public function changeOrderStatus(string $orderId, OrderStatusEnum $statusEnum): bool;

    /**
     * @param string $accountId
     * @return bool
     */
    public function getBandwidth(string $accountId): bool;

    /**
     * @param string|Account $account
     * @param bool $status
     * @return bool
     */
    public function changeAccountStatus(string|Account $account, bool $status = false): bool;
}
