<?php

namespace App\Services\Wallet;


use App\Enums\SpentCreditTypeEnum;
use App\Models\Bot;
use App\Models\User;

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
     * @param User $user
     * @param string $serverId
     * @param SpentCreditTypeEnum $typeEnum
     * @param string|null $amount
     * @return bool
     */
    public function decreaseBotCredit(Bot $bot, User $user, string $serverId, SpentCreditTypeEnum $typeEnum, ?string $amount = null): bool;

    /**
     * @param Bot $bot
     * @param string $amount
     * @return bool
     */
    public function increaseBotCredit(Bot $bot, string $amount): bool;
}
