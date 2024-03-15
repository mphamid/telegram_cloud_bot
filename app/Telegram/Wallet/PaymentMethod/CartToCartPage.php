<?php

namespace App\Telegram\Wallet\PaymentMethod;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\SendPhotoRequestDto;
use App\Enums\PaymentMethodEnum;
use App\Enums\PaymentMethodVariable\Cart2CartEnum;
use App\Enums\PaymentStatusEnum;
use App\Enums\ServerSaleStatusEnum;
use App\Enums\ServerStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Events\ReceivedCartToCartPhotoEvent;
use App\Models\Bot;
use App\Models\Payment;
use App\Models\User;
use App\Telegram\ClientMainMenuPage;
use App\Telegram\Wallet\UserWalletPage;

class CartToCartPage extends TelegramPage
{
    public string $callBackKey = 'CTC';

    public function __construct()
    {
        $this->variableMessage = [
            'sf' => __('client_pages.payment_method.cart_to_cart_prompt'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
    {
        if ($receiverBot->credit <= 0) {
            alert(
                botUsername: $receiverBot->username,
                accountId: $user->account_id,
                message: __('client_pages.payment_method.bot_not_enough_credit')
            );
            TelegramPageManager::getPageClass((new ClientMainMenuPage())->callBackKey)
                ->process(
                    user: $user,
                    receiverBot: $receiverBot,
                    pageDto: (new ChangePageDto())->setPage(ClientMainMenuPage::class)->setId($pageDto->getId()),
                    messageId: $messageId
                );
            return;
        }
        $this->user = $user;
        $this->pageDto = $pageDto;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    public function receivePhoto(SendPhotoRequestDto $requestDto): bool
    {
        $variable = $requestDto->getPromptQuestionDto()->getVariableName();
        if ($variable == 'sf') {
            $photo = $requestDto->getPhotos()->first();

            $payment = Payment::create([
                'bot_id' => $requestDto->getReceiverBot()->id,
                'user_id' => $requestDto->getUser()->id,
                'payment_method' => PaymentMethodEnum::cartToCart->value,
                'file_id' => $photo->get('file_id'),
                'status' => PaymentStatusEnum::inProgress,
                'description' => $requestDto->getCaption() ?? '',
                'amount' => null,
                'acceptor_id' => null,
            ]);
            $resellers = $requestDto->getReceiverBot()->admins()->where('is_active', true)->get();
            foreach ($resellers as $reseller) {
                ReceivedCartToCartPhotoEvent::dispatch($requestDto->getReceiverBot()->username, $payment->id, $reseller->id, $requestDto->getUser()->id);
            }
            $receivedPhotoMessageRow = $requestDto->getReceiverBot()->paymentMethodSettings()->where('name', Cart2CartEnum::ReceivedPhotoMessage->value)->first();
            $receivedPhotoMessage = empty($receivedPhotoMessageRow) ? __('pages.cart_to_cart.' . Cart2CartEnum::ReceivedPhotoMessage->value . '_default') : $receivedPhotoMessageRow->value;
            alert(
                botUsername: $requestDto->getReceiverBot()->username,
                accountId: $requestDto->getUser()->account_id,
                message: $receivedPhotoMessage,
                timeout: 0
            );
            return true;
        }
        return false;
    }

    protected function replyMessage(): string
    {
        $buyMessageRow = $this->receiverBot->paymentMethodSettings()->where('name', Cart2CartEnum::BuyMessage->value)->first();
        $cardRow = $this->receiverBot->paymentMethodSettings()->where('name', Cart2CartEnum::CardNumber->value)->inRandomOrder()->first();

        /*$creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
        $firstServer = $this->receiverBot->servers()
            ->where('status', ServerStatusEnum::Active->value)
            ->where('sale_status', ServerSaleStatusEnum::Active->value)
            ->first();
        $botMessage .= "\n";
        $botMessage .= __('pages.cart_to_cart.create_account_price') . ' : <code>' . number_format($this->receiverBot->create_price) . ' ' . $creditCurrency . '</code>' . "\n";
        if (!is_null($firstServer)) {
            $every = __('pages.cart_to_cart.every_bandwidth_price', ['bandwidth' => formatBytes($firstServer->payment_cycle), 'price' => number_format($firstServer->payment_price) . ' ' . $creditCurrency]);
            $botMessage .= __('pages.cart_to_cart.charge_account_price') . ' : <code>' . $every . '</code>';
        }*/
        $message = empty($buyMessageRow) ? __('pages.cart_to_cart.' . Cart2CartEnum::BuyMessage->value . '_default') : $buyMessageRow->value;
        $message .= "\n" . $cardRow?->value;
        return $message;
    }

    protected function keyboard()
    {
        if ($this->receiverBot->credit > 0) {
            $botButton[] = (new PromptButton())->setTitle(__('client_pages.payment_method.send_photo'))
                ->setPage($this->pageDto)
                ->setVariableName('sf')
                ->render();
        }

        $changePageButton = new ChangePageButton();

        $userWalletPage = (new PageDto())->setPage(UserWalletPage::class);
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [
            $changePageButton->setTitle(__('client_pages.manage_wallet'))->setPage($userWalletPage)->render(),
            $changePageButton->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()
        ];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
