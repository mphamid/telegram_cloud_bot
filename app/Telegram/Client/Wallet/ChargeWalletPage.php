<?php

namespace App\Telegram\Client\Wallet;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\SendPhotoRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Telegram\Client\ClientMainMenuPage;
use Telegram\Bot\Laravel\Facades\Telegram;
use Throwable;

class ChargeWalletPage extends TelegramPage
{
    public string $callBackKey = 'CW';

    public function __construct()
    {
        $this->variableMessage = [
            'c2c' => __('client_pages.user_wallet.cart_to_cart_description'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return __('client_pages.user_wallet.please_select_payment_method');
    }

    public function receivePhoto(SendPhotoRequestDto $requestDto): bool
    {
        $variable = $requestDto->getPromptQuestionDto()->getVariableName();
        if ($variable == 'c2c') {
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
                        'caption' => $requestDto->getCaption()??'',
                        'reply_markup' => json_encode(['inline_keyboard' => array_values($botButton)])
                    ]);
                } catch (Throwable $exception) {
                    continue;
                }
            }
            return true;
        }
        return false;
    }

    protected function keyboard()
    {
        $botButton[] = (new PromptButton())->setTitle(__('client_pages.user_wallet.cart_to_cart'))
                ->setPage($this->pageDto)
                ->setVariableName('c2c')
            ->render();
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $botButton[] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];

        return $this->inlineKeyboard(array_values($botButton));
    }
}
