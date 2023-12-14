<?php

namespace App\Services\Wallet;

use App\Models\Bot;

class WalletService implements WalletRepository
{

    /**
     * @inheritDoc
     */
    public function decreaseBotCredit(Bot $bot, string $amount): bool
    {
        // TODO: Implement decreaseBotCredit() method.
        return true;
    }

    /**
     * @inheritDoc
     */
    public function increaseBotCredit(Bot $bot, string $amount): bool
    {
        // TODO: Implement increaseBotCredit() method.
        return true;
    }

    /**
     * @inheritDoc
     */
    public function decreaseUserWallet(Bot $bot,string $userId, string $amount): bool
    {
        // TODO: Implement decreaseUserWallet() method.
        // TODO: calculate bot profit
        return true;
    }

    /**
     * @inheritDoc
     */
    public function increaseUserWallet(Bot $bot,string $userId, string $amount): bool
    {
        // TODO: Implement increaseUserWallet() method.
        return true;
    }
}
