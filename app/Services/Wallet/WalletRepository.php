<?php

namespace App\Services\Wallet;

use App\Enums\SpentCreditTypeEnum;
use App\Models\Bot;
use App\Models\User;
use App\Models\UserWallet;

interface WalletRepository
{
    /**
     * @param Bot $bot
     * @param User $user
     * @param string $serverId
     * @return bool
     */
    public function createAccount(Bot $bot, User $user, string $serverId): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string $serverId
     * @param string $amount
     * @param string $accountId
     * @return bool
     */
    public function chargeAccount(Bot $bot, User $user, string $serverId, string $amount, string $accountId): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string $amount
     * @return bool
     */
    public function decreaseUserWallet(Bot $bot, User $user, string $amount): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string $amount
     * @return bool
     */
    public function increaseUserWallet(Bot $bot, User $user, string $amount): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string $serverId
     * @param SpentCreditTypeEnum $typeEnum
     * @param string $amount
     * @param string $profit
     * @return bool
     */
    public function decreaseBotCredit(Bot $bot, User $user, string $serverId, SpentCreditTypeEnum $typeEnum, string $amount, string $profit): bool;

    /**
     * @param Bot $bot
     * @param string $amount
     * @return bool
     */
    public function increaseBotCredit(Bot $bot, string $amount): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @return UserWallet
     */
    public function getUserWallet(Bot $bot, User $user): UserWallet;
}
