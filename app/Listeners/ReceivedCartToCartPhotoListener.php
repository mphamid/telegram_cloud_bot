<?php

namespace App\Listeners;

use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\PaymentStatusEnum;
use App\Events\ReceivedCartToCartPhotoEvent;
use App\Models\Payment;
use App\Models\User;
use App\Telegram\PaymentManagement\PaymentShowPage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Telegram\Bot\Laravel\Facades\Telegram;

class ReceivedCartToCartPhotoListener implements ShouldQueue
{
    public $queue = 'telegram';

    /**
     * Create the event listener.
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     */
    public function handle(ReceivedCartToCartPhotoEvent $event): void
    {
        $payment = Payment::query()
            ->where('status', [PaymentStatusEnum::inProgress, PaymentStatusEnum::waitToConfirm])
            ->where('id', $event->paymentId)
            ->first();
        if (is_null($payment)) {
            return;
        }
        $receiverUser = User::query()->where('id', $event->receiverUserId)->first();
        $senderUser = User::query()->where('id', $event->senderUserId)->first();
        $message = __('pages.payment_management.new_pending_payment', ['account_id' => $senderUser->account_id, 'username' => $senderUser->username, 'description' => $payment->description]);
        $page = (new PageDto())->setPage(PaymentShowPage::class)->setId($event->paymentId);
        $promptButton = (new PromptButton())->setPage($page);
        $botButton[] = $promptButton->setTitle(__('pages.payment_management.accept_payment'))
            ->setVariableName('ap')
            ->render();
        $botButton[] = $promptButton->setTitle(__('pages.payment_management.reject_payment'))
            ->setVariableName('rp')
            ->render();

        $sendMessage = Telegram::bot($event->botUserName)->sendPhoto([
            'chat_id' => $receiverUser->account_id,
            'photo' => $payment->file_id,
            'caption' => $message,
            'reply_markup' => json_encode(['inline_keyboard' => array_values($botButton)])
        ]);
        $payment->paymentSentMessages()
            ->create([
                'user_id' => $receiverUser->id,
                'message_id' => $sendMessage->get('message_id'),
                'receiver_type' => 'support',
            ]);
        $payment->status = PaymentStatusEnum::waitToConfirm;
        $payment->save();
        return;
    }
}
