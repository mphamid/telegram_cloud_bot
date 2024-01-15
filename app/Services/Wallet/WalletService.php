<?php

namespace App\Services\Wallet;

use App\Base\TelegramPageManager;
use App\Enums\SpentCreditTypeEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Enums\TransactionTypeEnum;
use App\Models\Account;
use App\Models\Bot;
use App\Models\SpentBotCredit;
use App\Models\User;
use App\Models\UserWallet;
use DB;
use Exception;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Throwable;

class WalletService implements WalletRepository
{
    /**
     * @inheritDoc
     * @throws WalletException
     * @throws Throwable
     */
    public function createAccount(Bot $bot, User $user, Account $account, string $serverId): bool
    {
        try {
            DB::beginTransaction();
            $amount = $bot->create_price;
            $profit = ($amount * ($bot->create_fee / 100));
            if (!$this->decreaseUserWallet($bot, $user, $amount, $account, TransactionTypeEnum::createAccount)) {
                throw new WalletException(WalletException::NOT_ENOUGH_USER_CREDIT);
            }
            $this->decreaseBotCredit($bot, $user, $serverId, SpentCreditTypeEnum::CreateAccount, $amount, $profit);
            DB::commit();
            return true;
        } catch (Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }
    }

    /**
     * @inheritDoc
     */
    public function decreaseUserWallet(Bot $bot, User $user, string $amount, Model $morph, TransactionTypeEnum $typeEnum): bool
    {
        try {
            DB::beginTransaction();
            $wallet = UserWallet::where('user_id', $user->id)
                ->where('bot_id', $bot->id)
                ->where('currency', 'IRT')->first();
            $transaction = $wallet->transactions()->create([
                'balance' => $amount,
                'type' => $typeEnum->value,
                'applicator_type' => get_class($morph),
                'applicator_id' => $morph->id,
            ]);
            $result = $wallet->update(['balance' => DB::raw('`balance`-' . $amount)]);
            DB::commit();
            return $result;
        } catch (Exception $exception) {
            DB::rollBack();
        }
        return false;
    }

    /**
     * @inheritDoc
     */
    public function decreaseBotCredit(Bot $bot, User $user, ?string $serverId, SpentCreditTypeEnum $typeEnum, string $amount, string $profit): bool
    {
        SpentBotCredit::query()->create([
            'server_id' => $serverId,
            'bot_id' => $bot->id,
            'user_id' => $user->id,
            'credit' => $amount,
            'profit' => $profit,
            'type' => $typeEnum,
            'withdraw_by_admin' => false,
        ]);
        return $bot->update(['credit' => DB::raw('`credit`-' . $profit)]);
    }

    /**
     * @inheritDoc
     * @throws WalletException
     * @throws Throwable
     */
    public function chargeAccount(Bot $bot, User $user, string $serverId, Account $account, string $amount): bool
    {
        try {
            DB::beginTransaction();
            if (!$this->decreaseUserWallet($bot, $user, $amount, $account, TransactionTypeEnum::chargeAccount)) {
                insufficientAlert($bot->username, $user->id);
                throw new WalletException(WalletException::NOT_ENOUGH_USER_CREDIT);
            }
            DB::commit();
            return true;
        } catch (Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }
    }

    /**
     * @inheritDoc
     */
    public function increaseBotCredit(Bot $bot, string $amount): bool
    {
        return $bot->update(['credit' => DB::raw('`credit`+' . $amount)]);
    }

    /**
     * @inheritDoc
     */
    public function increaseUserWallet(Bot $bot, User $user, string $amount, Model $morph, TransactionTypeEnum $typeEnum = TransactionTypeEnum::chargeWallet): bool
    {
        try {
            DB::beginTransaction();
            $wallet = UserWallet::where('user_id', $user->id)
                ->where('bot_id', $bot->id)
                ->where('currency', 'IRT')->first();
            if (is_null($wallet)) {
                $wallet = UserWallet::create([
                    'user_id' => $user->id,
                    'bot_id' => $bot->id,
                    'currency' => 'IRT',
                    'balance' => 0,
                    'blocked_balance' => 0,
                ]);
            }
            $transaction = $wallet->transactions()->create([
                'balance' => $amount,
                'type' => $typeEnum->value,
                'applicator_type' => get_class($morph),
                'applicator_id' => $morph->id,
            ]);
            $profit = ($amount * ($bot->charge_fee / 100));
            $this->decreaseBotCredit($bot, $user, null, SpentCreditTypeEnum::ChargeWallet, $amount, $profit);
            $result = $wallet->update(['balance' => DB::raw('`balance`+' . $amount)]);
            DB::commit();
            alert($bot->username, $user->account_id, __('pages.payment_management.accept_message', ['amount' => number_format($amount)]), 0);
            $receiverBot = $user->bot()->where('username', $bot->username)->first();
            $user->accessLevel = AccessLevelEnum::Client;
            if (!empty($receiverBot->pivot->last_payment_state)) {
                TelegramPageManager::processCallBackQuery(
                    user: $user,
                    receiverBot: $receiverBot,
                    callbackQuery: $receiverBot->pivot->last_payment_state,
                    replyToSender: false
                );
            }

            return $result;
        } catch (Exception $exception) {
            Log::critical('increase user wallet :', [$exception]);
            DB::rollBack();
            throw $exception;
        }
    }

    /**
     * @inheritDoc
     */
    public function getUserWallet(Bot $bot, User $user): UserWallet
    {
        return UserWallet::firstOrCreate(
            [
                'user_id' => $user->id,
                'bot_id' => $bot->id,
                'currency' => 'IRT'
            ],
            [
                'user_id' => $user->id,
                'bot_id' => $bot->id,
                'currency' => 'IRT',
                'balance' => 0,
                'blocked_balance' => 0
            ]
        );
    }
}
