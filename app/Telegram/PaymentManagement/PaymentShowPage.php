<?php

namespace App\Telegram\PaymentManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\Enums\PaymentStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Enums\Telegram\CallbackTypeEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Account;
use App\Models\Bot;
use App\Models\Payment;
use App\Models\User;
use App\Services\Account\AccountRepository;
use App\Services\Wallet\WalletRepository;
use App\Telegram\Wallet\UserWalletPage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PaymentShowPage extends TelegramPage
{
    public string $callBackKey = 'PS';

    private ?string $id;

    public function __construct()
    {
        $this->variableMessage = [
            'ap' => __('pages.payment_management.prompt.accept'),
            'rp' => __('pages.payment_management.prompt.reject'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    public function setVariable(User $user, Bot $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $payment = Payment::query()
            ->where('status', PaymentStatusEnum::waitToConfirm->value)
            ->where('id', $id)
            ->first();
        if (is_null($payment)) {
            return false;
        }
        $botUsername = $payment->bot->username;
        $paymentUser = $payment->user;
        //Accept Payment
        if ($variableName == 'ap') {
            $value = persianToEnglishNumber($value);
            if (!is_numeric($value)) {
                alert($botUsername, $user->account_id, 'Please enter valid number', 7);
                return false;
            }
            try {
                DB::beginTransaction();
                $payment->amount = $value;
                $payment->status = PaymentStatusEnum::accepted->value;
                $payment->acceptor_id = $user->id;
                $payment->save();
                //Charge Wallet
                $walletService = resolve(WalletRepository::class);
                $walletService->increaseUserWallet(
                    bot: $payment->bot,
                    user: $paymentUser,
                    amount: $value,
                    morph: $user
                );
                DB::commit();
                $accountService = resolve(AccountRepository::class);
                $accounts = Account::with(['bot', 'user', 'server'])
                    ->where('bot_id', $payment->bot_id)
                    ->where('user_id', $payment->user_id)
                    ->where('is_active', false)
                    ->get();
                foreach ($accounts as $account) {
                    $accountService->changeAccountStatus($account, true);
                }
            } catch (\Throwable $exception) {
                Log::critical('accept payment :', [$exception]);
                DB::rollBack();
                throw $exception;
            }
        }
        //Reject Payment
        if ($variableName == 'rp') {
            $payment->status = PaymentStatusEnum::rejected->value;
            $payment->save();
            //sent a message to User with $value
            alert($botUsername, $paymentUser->account_id, __('pages.payment_management.reject_message', ['message' => $value]), 0);
            $paymentUser->accessLevel = AccessLevelEnum::Client;
            TelegramPageManager::processCallBackQuery(
                user: $paymentUser,
                receiverBot: $paymentUser->bot()->where('username', $botUsername)->first(),
                callbackQuery: CallbackTypeEnum::ChangePage->value . '|' . (new UserWalletPage())->callBackKey . '|',
                replyToSender: false
            );
        }
        //remove all support messages
        $sentMessages = $payment->paymentSentMessages()
            ->with('user')
            ->where('receiver_type', 'support')
            ->get();
        foreach ($sentMessages as $sentMessage) {
            dispatch(new TelegramDeleteMessageJob(
                $botUsername,
                $sentMessage->user->account_id,
                $sentMessage->message_id
            ))->onQueue('telegram');
        }
        return false;
    }


    protected function replyMessage(): string
    {
        return 'payment show';
    }

    protected function keyboard()
    {
        return null;
    }
}
