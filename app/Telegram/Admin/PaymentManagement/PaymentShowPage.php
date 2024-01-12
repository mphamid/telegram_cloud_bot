<?php

namespace App\Telegram\Admin\PaymentManagement;

use App\Base\TelegramPage;
use App\Enums\PaymentStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\Payment;
use App\Models\User;
use App\Models\UserWallet;
use Illuminate\Support\Facades\DB;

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
            try {
                DB::beginTransaction();
                $payment->amount = $value;
                $payment->status = PaymentStatusEnum::accepted->value;
                $payment->save();
                //Charge Wallet
                UserWallet::query()
                    ->where('user_id', $paymentUser->id)
                    ->where('bot_id', $payment->bot->id)
                    ->where('currency', 'IRT')
                    ->update(['balance' => DB::raw('`balance`+' . $value)]);
                DB::commit();
            } catch (\Throwable $exception) {
                DB::rollBack();
                throw $exception;
            }
            alert($botUsername, $paymentUser->account_id, __('pages.payment_management.accept_message', ['amount' => number_format($value)]), 0);
        }
        //Reject Payment
        if ($variableName == 'rp') {
            $payment->status = PaymentStatusEnum::rejected->value;
            $payment->save();
            //sent a message to User with $value
            alert($botUsername, $paymentUser->account_id, __('pages.payment_management.reject_message', ['message' => $value]), 0);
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
