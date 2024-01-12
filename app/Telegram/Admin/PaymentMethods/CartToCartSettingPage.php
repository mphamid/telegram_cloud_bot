<?php

namespace App\Telegram\Admin\PaymentMethods;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\PaymentMethodVariable\Cart2CartEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Admin\BotManagement\BotPaymentListPage;
use App\Telegram\Reseller\ResellerMainMenuPage;
use Exception;

class CartToCartSettingPage extends TelegramPage
{
    public string $callBackKey = 'CTCS';

    public function __construct()
    {
        $this->variableMessage['b'] = __('pages.cart_to_cart.c2c_buy_message_description');
        $this->variableMessage['r'] = __('pages.cart_to_cart.c2c_revieved_photo_message_description');
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    /**
     * @throws Exception
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $variableMapper = [
            'b' => Cart2CartEnum::BuyMessage,
            'r' => Cart2CartEnum::RevievedPhotoMessage,
        ];
        $selectedBot = Bot::query()->with('servers')->where('username', $id)->first();
        if (is_null($selectedBot)) {
            throw new Exception('Bot not found');
        }
        $name = $variableMapper[$variableName];
        $variable = $selectedBot->paymentMethodSettings()->where('name', $name)->first();
        if (is_null($variable)) {
            return (bool)$selectedBot->paymentMethodSettings()->create(['name' => $name, 'value' => $value]);
        }
        return $variable->update(['value', $value]);
    }

    protected function replyMessage(): string
    {
        $selectedBot = Bot::query()->where('username', $this->pageDto->getId())->first();
        if (is_null($selectedBot)) {
            return __('pages.record_not_found');
        }
        $buyMessageRow = $selectedBot->paymentMethodSettings()->where('name', Cart2CartEnum::BuyMessage->value)->first();
        $buyMessage = empty($buyMessageRow) ? '---' : $buyMessageRow->value;
        $message = Cart2CartEnum::BuyMessage->title() . ": \n <code>" . $buyMessage . "</code>\n\n";

        $revievedPhotoMessageRow = $selectedBot->paymentMethodSettings()->where('name', Cart2CartEnum::RevievedPhotoMessage->value)->first();
        $revievedPhotoMessage = empty($revievedPhotoMessageRow) ? '---' : $revievedPhotoMessageRow->value;
        $message .= Cart2CartEnum::RevievedPhotoMessage->title() . ": \n <code>" . $revievedPhotoMessage . "</code>";
        return $message;
    }

    protected function keyboard()
    {
        $promptButton = (new PromptButton())->setPage($this->pageDto);
        $variables = [Cart2CartEnum::BuyMessage, Cart2CartEnum::RevievedPhotoMessage];
        foreach ($variables as $variable) {
            $buttonArray[] = $promptButton->setTitle(__('pages.edit') . $variable->title())->setVariableName($variable->minimal_variable_name())->render();
        }
        $buttonArray[] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        $mainPage = ($this->user->accessLevel == AccessLevelEnum::Admin)
            ? (new PageDto())->setPage(AdminMainMenuPage::class)
            : (new PageDto())->setPage(ResellerMainMenuPage::class);
        $botPaymentListPage = (new PageDto())->setPage(BotPaymentListPage::class)->setId($this->pageDto->getId());

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.bot_show.payment_method_settings'))->setPage($botPaymentListPage)->render(),
        ];
    }

}
