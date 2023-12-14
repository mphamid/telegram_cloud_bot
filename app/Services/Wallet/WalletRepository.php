<?php

namespace App\Services\Wallet;


use App\Models\Bot;

interface WalletRepository
{
    /**
     * @param Bot $bot
     * @param string $userId
     * @param string $amount
     * @return bool
     */
    public function decreaseUserWallet(Bot $bot, string $userId, string $amount): bool;

    /**
     * @param Bot $bot
     * @param string $userId
     * @param string $amount
     * @return bool
     */
    public function increaseUserWallet(Bot $bot, string $userId, string $amount): bool;

    /**
     * @param Bot $bot
     * @param string $amount
     * @return bool
     */
    public function decreaseBotCredit(Bot $bot, string $amount): bool;

    /**
     * @param Bot $bot
     * @param string $amount
     * @return bool
     */
    public function increaseBotCredit(Bot $bot, string $amount): bool;
}
