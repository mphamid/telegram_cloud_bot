<?php

namespace App\Services\Wallet;


interface WalletRepository
{
    /**
     * @param string $userId
     * @param string $amount
     * @return bool
     */
    public function decreaseUserWallet(string $userId, string $amount): bool;

    /**
     * @param string $userId
     * @param string $amount
     * @return bool
     */
    public function increaseUserWallet(string $userId, string $amount): bool;

    /**
     * @param string $botId
     * @param string $amount
     * @return bool
     */
    public function decreaseBotCredit(string $botId, string $amount): bool;

    /**
     * @param string $botId
     * @param string $amount
     * @return bool
     */
    public function increaseBotCredit(string $botId, string $amount): bool;
}
