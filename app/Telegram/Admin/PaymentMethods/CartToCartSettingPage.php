<?php

namespace App\Telegram\Admin\PaymentMethods;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Admin\BotManagement\BotPaymentListPage;
use Exception;
use Illuminate\Support\Facades\Validator;

class CartToCartSettingPage extends TelegramPage
{
    public string $callBackKey = 'CTCS';

    public function __construct()
    {
        $this->variableMessage['wm'] = __('pages.bot_show.prompt.welcome_message');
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
        $validator = Validator::make(['description' => $value], [
            'description' => 'required|string|min:20',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        $selectedBot = Bot::query()->with('servers')->where('username', $id)->first();

        return $selectedBot->update(['welcome_message' => $value]);
    }

    protected function replyMessage(): string
    {
        $selectedBot = Bot::query()->with('servers')->where('username', $this->pageDto->getId())->first();
        if (is_null($selectedBot)) {
            return __('pages.record_not_found');
        }

        return empty($selectedBot->welcome_message) ? '---' : $selectedBot->welcome_message;
    }

    protected function keyboard()
    {
        $promptButton = (new PromptButton())->setPage($this->pageDto);
        $buttonArray[] = $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.welcome_message'))->setVariableName('wm')->render();
        $buttonArray[] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);
        $botPaymentListPage = (new PageDto())->setPage(BotPaymentListPage::class)->setId($this->id);

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.bot_show.payment_method_settings'))->setPage($botPaymentListPage)->render(),
        ];
    }

}
