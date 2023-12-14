<?php

namespace App\Services\Wallet;

class WalletService implements WalletRepository
{

    /**
     * @inheritDoc
     */
    public function decreaseBotCredit(string $botId, string $amount): bool
    {
        // TODO: Implement decreaseBotCredit() method.
        return true;
    }

    /**
     * @inheritDoc
     */
    public function increaseBotCredit(string $botId, string $amount): bool
    {
        // TODO: Implement increaseBotCredit() method.
        return true;
    }

    /**
     * @inheritDoc
     */
    public function decreaseUserWallet(string $userId, string $amount): bool
    {
        // TODO: Implement decreaseUserWallet() method.
        return true;
    }

    /**
     * @inheritDoc
     */
    public function increaseUserWallet(string $userId, string $amount): bool
    {
        // TODO: Implement increaseUserWallet() method.
        return true;
    }
}
