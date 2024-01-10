<?php

namespace App\Telegram\Client\Wallet;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\Client\ClientMainMenuPage;
use App\Telegram\Client\Wallet\PaymentMethod\CartToCartPage;

class SelectPaymentMethodPage extends TelegramPage
{
    public string $callBackKey = 'SPM';


    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return __('client_pages.user_wallet.please_select_payment_method');
    }


    protected function keyboard()
    {
        $mainPage = (new PageDto())->setPage(CartToCartPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('client_pages.payment_method.cart_to_cart'))->setPage($mainPage)->render()];

        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
