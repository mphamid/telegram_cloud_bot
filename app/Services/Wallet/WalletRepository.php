<?php

namespace App\Services\Wallet;

use App\Enums\SpentCreditTypeEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Account;
use App\Models\Bot;
use App\Models\User;
use App\Models\UserWallet;
use Illuminate\Database\Eloquent\Model;

interface WalletRepository
{
    /**
     * @param Bot $bot
     * @param User $user
     * @param Account $account
     * @param string $serverId
     * @return bool
     */
    public function createAccount(Bot $bot, User $user, Account $account, string $serverId): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string $serverId
     * @param Account $account
     * @param string $amount
     * @return bool
     */
    public function chargeAccount(Bot $bot, User $user, string $serverId, Account $account, string $amount): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string $amount
     * @param TransactionTypeEnum $typeEnum
     * @param Model $morph
     * @return bool
     */
    public function decreaseUserWallet(Bot $bot, User $user, string $amount, Model $morph, TransactionTypeEnum $typeEnum): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string $amount
     * @param Model $morph
     * @param TransactionTypeEnum $typeEnum
     * @return bool
     */
    public function increaseUserWallet(Bot $bot, User $user, string $amount, Model $morph, TransactionTypeEnum $typeEnum = TransactionTypeEnum::chargeWallet): bool;

    /**
     * @param Bot $bot
     * @param User $user
     * @param string|null $serverId
     * @param SpentCreditTypeEnum $typeEnum
     * @param string $amount
     * @param string $profit
     * @return bool
     */
    public function decreaseBotCredit(Bot $bot, User $user, ?string $serverId, SpentCreditTypeEnum $typeEnum, string $amount, string $profit): bool;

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
