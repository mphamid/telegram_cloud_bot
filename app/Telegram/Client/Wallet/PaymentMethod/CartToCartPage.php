<?php

namespace App\Telegram\Client\Wallet\PaymentMethod;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\SendPhotoRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\Client\ClientMainMenuPage;
use App\Telegram\Client\Wallet\UserWalletPage;
use Telegram\Bot\Laravel\Facades\Telegram;
use Throwable;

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

    public function receivePhoto(SendPhotoRequestDto $requestDto): bool
    {
        $variable = $requestDto->getPromptQuestionDto()->getVariableName();
        if ($variable == 'sf') {
            $photo = $requestDto->getPhotos()->first();

            $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
            $botButton[] = [(new ChangePageButton())->setTitle(__('client_pages.user_wallet.charge_wallet'))->setPage($mainPage)->render()];

            $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
            $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];
            $resellers = $requestDto->getReceiverBot()->admins()->where('is_active', true)->get();
            foreach ($resellers as $reseller) {
                try {
                    Telegram::bot($requestDto->getReceiverBot()->username)->sendPhoto([
                        'chat_id' => $reseller->account_id,
                        'photo' => $photo->get('file_id'),
                        'caption' => $requestDto->getCaption() ?? '',
                        'reply_markup' => json_encode(['inline_keyboard' => array_values($botButton)])
                    ]);
                } catch (Throwable $exception) {
                    continue;
                }
            }
            alert(
                botUsername: $requestDto->getReceiverBot()->username,
                accountId: $requestDto->getUser()->account_id,
                message: 'تصویر ارسالی شما دریافت شد و برای پشتیبان ارسال شد به محض تایید حساب کاربری شما شارژ خواهد شد'
            );
            return true;
        }
        return false;
    }

    protected function replyMessage(): string
    {
        return __('client_pages.user_wallet.please_select_payment_method');
    }

    protected function keyboard()
    {
        $botButton[] = (new PromptButton())->setTitle(__('client_pages.payment_method.send_photo'))
            ->setPage($this->pageDto)
            ->setVariableName('sf')
            ->render();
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
