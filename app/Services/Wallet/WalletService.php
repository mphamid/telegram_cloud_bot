<?php

namespace App\Services\Wallet;

use App\Enums\SpentCreditTypeEnum;
use App\Models\Bot;
use App\Models\SpentBotCredit;
use App\Models\User;

class WalletService implements WalletRepository
{

    /**
     * @inheritDoc
     * @throws WalletException
     */
    public function decreaseBotCredit(Bot $bot, User $user, string $serverId, SpentCreditTypeEnum $typeEnum, ?string $amount = null): bool
    {
        $profit = null;
        if ($typeEnum == SpentCreditTypeEnum::CreateAccount) {
            $amount = $bot->create_price;
            $profit = ($bot->create_price * ($bot->create_fee / 100));
        }
        if (empty($amount)) {
            throw new WalletException(WalletException::EMPTY_CREDIT_AMOUNT);
        }
        if (empty($profit)) {
            $profit = ($bot->create_price * ($bot->charge_fee / 100));
        }
        SpentBotCredit::query()->create([
            'server_id' => $serverId,
            'bot_id' => $bot->id,
            'user_id' => $user->id,
            'credit' => $amount,
            'profit' => $profit,
            'type' => $typeEnum,
            'withdraw_by_admin' => false
        ]);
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
