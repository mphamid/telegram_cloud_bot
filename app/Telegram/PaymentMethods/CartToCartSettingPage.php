<?php

namespace App\Telegram\PaymentMethods;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\PaymentMethodVariable\Cart2CartEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\BotManagement\BotPaymentListPage;
use App\Telegram\ResellerMainMenuPage;
use Exception;

class CartToCartSettingPage extends TelegramPage
{
    public string $callBackKey = 'CTCS';

    public function __construct()
    {
        $this->variableMessage['b'] = __('pages.cart_to_cart.c2c_buy_message_description');
        $this->variableMessage['r'] = __('pages.cart_to_cart.c2c_received_photo_message_description');
        $this->variableMessage['cn'] = __('pages.cart_to_cart.c2c_card_number_description');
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
            'r' => Cart2CartEnum::ReceivedPhotoMessage,
        ];
        $selectedBot = Bot::query()->with('servers')->where('username', $id)->first();
        if (is_null($selectedBot)) {
            throw new Exception('Bot not found');
        }
        $name = $variableMapper[$variableName];
        $variable = ($variableName == 'cn')
            ? null
            : $selectedBot->paymentMethodSettings()->where('name', $name)->first();
        if (is_null($variable)) {
            return (bool)$selectedBot->paymentMethodSettings()->create(['name' => $name, 'value' => $value]);
        }
        return $variable->update(['value' => $value]);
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

        $receivedPhotoMessageRow = $selectedBot->paymentMethodSettings()->where('name', Cart2CartEnum::ReceivedPhotoMessage->value)->first();
        $receivedPhotoMessage = empty($receivedPhotoMessageRow) ? '---' : $receivedPhotoMessageRow->value;
        $message .= Cart2CartEnum::ReceivedPhotoMessage->title() . ": \n <code>" . $receivedPhotoMessage . "</code>\n";
        $message .= __('pages.cart_to_cart.select_randomly') . "\n";
        $message .= __('pages.cart_to_cart.click_to_delete');
        return $message;
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'dc' => 'deleteCardNumber'
        };
    }

    public function deleteCardNumber(RunActionRequestDto $requestDto): bool
    {
        $selectedBot = Bot::query()->where('username', $requestDto->getId())->first();
        $cardRecord = $selectedBot->paymentMethodSettings()
            ->where('name', Cart2CartEnum::CardNumber->value)
            ->where('id', $requestDto->getValue());
        $cardRecord->delete();
        return true;
    }

    protected function keyboard()
    {
        $selectedBot = Bot::query()->where('username', $this->pageDto->getId())->first();
        $promptButton = (new PromptButton())->setPage($this->pageDto);
        $cartNumbers = $selectedBot->paymentMethodSettings()
            ->where('name', Cart2CartEnum::CardNumber->value)
            ->simplePaginate(8, ['*'], 'page', $this->pageDto->getPageNumber());

        $bt = (new ActionButton())->setPage($this->pageDto)->setActionName('dc');
        foreach ($cartNumbers as $cartNumber) {
            $buttonArray[] = [$bt->setValue($cartNumber->id)->setTitle($cartNumber->value)->render()[0]];
        }
        $page = (new PageDto())->setPage(self::class)->setId($this->pageDto->getId());
        $paginationKey = $this->getPaginateKey($cartNumbers, $page);
        if (!empty($paginationKey)) {
            $buttonArray[] = $paginationKey;
        }
        $buttonArray[] = $promptButton->setTitle(__('pages.cart_to_cart.add_new_card'))->setVariableName('cn')->render();
        $variables = [Cart2CartEnum::BuyMessage, Cart2CartEnum::ReceivedPhotoMessage];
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
