<?php

namespace App\Telegram\Wallet;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Enums\ServerStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\ClientMainMenuPage;
use App\Telegram\Wallet\PaymentMethod\CartToCartPage;

class SelectPaymentMethodPage extends TelegramPage
{
    public string $callBackKey = 'SPM';

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
    {
        $activeServer = $this->receiverBot->servers()->where('status', ServerStatusEnum::Active->value)->first();
        if (!is_null($activeServer)) {
            TelegramPageManager::getPageClass((new CartToCartPage())->callBackKey)
                ->process(
                    user: $user,
                    receiverBot: $receiverBot,
                    pageDto: (new ChangePageDto())->setPage(CartToCartPage::class)->setId($pageDto->getId()),
                    messageId: $messageId
                );
        }
        return;
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return __('client_pages.user_wallet.dont_have_active_server');
//        return __('client_pages.user_wallet.please_select_payment_method');
    }


    protected function keyboard()
    {
        /*$mainPage = (new PageDto())->setPage(CartToCartPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('client_pages.payment_method.cart_to_cart'))->setPage($mainPage)->render()];*/

        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
