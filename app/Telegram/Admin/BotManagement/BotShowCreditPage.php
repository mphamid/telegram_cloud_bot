<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\BotCreditLog;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;
use Morilog\Jalali\Jalalian;
use Telegram\Bot\Laravel\Facades\Telegram;
use Throwable;

class BotShowCreditPage extends TelegramPage
{
    public string $callBackKey = "BSC";
    private ?string $id;

    public function __construct()
    {
        $this->variableMessage['d'] = __('pages.bot_show_credit.prompt.description');
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->user = $user;
        $this->pageDto = $pageDto;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    /**
     * @param User $user
     * @param $receiverBot
     * @param string|null $id
     * @param string $variableName
     * @param string|null $value
     * @return bool
     * @throws Exception
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $validator = Validator::make(['description' => $value], [
            'description' => "required|string"
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        $this->id = $id;
        return match ($variableName) {
            'd' => $this->editDescription($value),
            default => false
        };
    }

    /**
     * @param string $value
     * @return bool
     * @throws Throwable
     */
    private function editDescription(string $value): bool
    {
        $credit = BotCreditLog::query()->where('id', $this->id)->first();
        if (is_null($credit)) {
            return false;
        }
        return $credit->update(['description' => $value]);
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'd' => 'delete'
        };
    }

    public function delete(RunActionRequestDto $request): bool
    {
        $message = Telegram::bot($request->getReceiverBot()->username)->sendMessage([
            'chat_id' => $request->getUser()->account_id,
            'parse_mode' => 'HTML',
            'text' => __('pages.disable_future')
        ]);
        dispatch(new TelegramDeleteMessageJob($request->getReceiverBot()->username, $request->getUser()->account_id, $message->get('message_id')))
            ->delay(now()->addSeconds(15))->onQueue('telegram');
        return false;
    }

    protected function replyMessage(): string
    {
        $credit = BotCreditLog::query()->where('id', $this->id)->first();
        $selectedBot = $credit->bot;
        $creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
        $message =
            '<b>' . __('pages.bot_show.name') . '</b> : ' . (empty($selectedBot->name) ? '⛔️' : $selectedBot->name) . "\n" .
            '<b>' . __('pages.bot_show.username') . '</b> : @' . $selectedBot->username . "\n" .
            '<b>' . __('pages.bot_show_credit.transaction_at') . "</b> : \n" . Jalalian::fromCarbon($credit->created_at)->format('Y-m-d H:i:s') . "\n" .
            '<b>' . __('pages.bot_show_credit.amount') . " ( " . $creditCurrency . " )</b> : \n" . number_format($credit->credit) . "\n" .
            '<b>' . __('pages.bot_show_credit.description') . "</b> : \n" . (empty($credit->description) ? '⛔️' : $credit->description) . "\n";
        return $message;
    }

    protected function keyboard()
    {
        $credit = BotCreditLog::query()->where('id', $this->id)->first();

        $arrayIndex = 0;
        $thisPage = (new PageDto())->setPage(self::class)->setId($this->id);
        $promptButton = (new PromptButton())->setPage($thisPage);
        $botCreditPage = (new PageDto())->setPage(BotCreditListPage::class)->setId($credit->bot->username);
        $actionButton = (new ActionButton())->setPage($thisPage)->setActionName('d');
        $buttonArray[++$arrayIndex] = array_merge(
            $actionButton->setTitle(__('pages.bot_show_credit.delete_transaction'))->render(),
            $promptButton->setTitle(__('pages.edit') . ' ' . __('pages.bot_show_credit.description'))->setVariableName('d')->render()
        );
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);
        $buttonArray[++$arrayIndex] = [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.bot_show.manage_credit'))->setPage($botCreditPage)->render(),
        ];

        return $this->inlineKeyboard(array_values($buttonArray));
    }
}
