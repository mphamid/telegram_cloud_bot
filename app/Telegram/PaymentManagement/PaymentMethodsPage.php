<?php

namespace App\Telegram\PaymentManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\BotManagement\BotShowPage;
use App\Telegram\PaymentMethods\CartToCartSettingPage;
use App\Telegram\ResellerMainMenuPage;

class PaymentMethodsPage extends TelegramPage
{
    public string $callBackKey = 'BPL';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }


    protected function replyMessage(): string
    {
        return __('pages.payment_list.main');
    }

    protected function keyboard()
    {
        $cartToCartPage = (new PageDto())->setPage(CartToCartSettingPage::class)->setId($this->pageDto->getId());
        $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.payment_list.cart_to_cart'))->setPage($cartToCartPage)->render()];
        $buttonArray[] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        return ($this->user->accessLevel == AccessLevelEnum::Admin)
            ? $this->adminNavigationButton()
            : $this->resellerNavigationButton();
    }

    private function adminNavigationButton(): array
    {
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);
        $editBotPage = (new PageDto())->setPage(BotShowPage::class)->setId($this->pageDto->getId());

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_edit'))->setPage($editBotPage)->render(),
        ];
    }

    private function resellerNavigationButton(): array
    {
        $adminMainPage = (new PageDto())->setPage(ResellerMainMenuPage::class);
        $editBotPage = (new PageDto())->setPage(BotShowPage::class)->setId($this->pageDto->getId());

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.reseller_main.bot_setting'))->setPage($editBotPage)->render(),
        ];
    }
}
