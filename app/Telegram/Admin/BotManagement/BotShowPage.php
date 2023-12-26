<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\ServerSelectionType;
use App\Enums\Telegram\AccessLevelEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Reseller\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Cache;
use Telegram\Bot\Laravel\Facades\Telegram;

class BotShowPage extends TelegramPage
{
    public string $callBackKey = "BS";
    private ?bot $selectedBot;
    private ?string $id;

    public function __construct()
    {
        $this->variableMessage = [
            'n' => __('pages.bot_show.prompt.name'),
            'u' => __('pages.bot_show.prompt.username'),
            't' => __('pages.bot_show.prompt.token'),
            'f' => __('pages.bot_show.prompt.create_fee'),
            'cf' => __('pages.bot_show.prompt.charge_fee'),
            'cp' => __('pages.bot_show.prompt.create_price'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->user = $user;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'sst' => 'setSelectType'
        };
    }

    public function setSelectType(RunActionRequestDto $requestDto): bool
    {
        $bot = Bot::query()->where('username', $requestDto->getId())->first();
        $bot->server_selection = ServerSelectionType::from($requestDto->getValue());
        return $bot->save();
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->selectedBot = Bot::query()->where('username', $id)->first();
        if (is_null($this->selectedBot)) {
            return false;
        }

        if ($this->selectedBot->id == $receiverBot->id && !in_array($variableName, ['n', 'cp'])) {
            return $this->SameBotError($receiverBot, $user);
        }
        $variables = ['n' => 'name', 'u' => 'username', 't' => 'token', 'a' => 'is_active', 'f' => 'create_fee', 'cf' => 'charge_fee', 'cp' => 'create_price'];
        if (array_key_exists($variableName, $variables)) {
            if ($variableName == 'a') {
                $value = boolval($value);
            }
            if ($variableName == 'f') {
                $value = ($value > 99 || $value < 0) ? config('telegram.default_fee') : $value;
            }
            if ($variableName == 'u') {
                Cache::delete('bot' . $this->selectedBot->id);
            }
            $this->selectedBot->update([$variables[$variableName] => $value]);
            return true;
        }
        return false;
    }

    /**
     * @param $receiverBot
     * @param User $user
     * @return false
     */
    public function SameBotError($receiverBot, User $user): bool
    {
        try {
            $message = Telegram::bot($receiverBot->username)->sendMessage([
                'chat_id' => $user->account_id,
                'text' => __('pages.bot_show.can_not_edit_current_bot')
            ]);
            dispatch(new TelegramDeleteMessageJob($receiverBot->username, $user->account_id, $message->get('message_id')))
                ->delay(now()->addSeconds(10))->onQueue('telegram');
        } catch (Exception $exception) {

        }
        return false;
    }

    protected function replyMessage(): string
    {
        $this->selectedBot = Bot::query()->with('servers')->withCount('users')->where('username', $this->id)->first();
        return $this->botDetail($this->selectedBot);
    }

    /**
     * @param Bot|null $selectedBot
     * @param User|null $user
     * @return string
     */
    public function botDetail(?Bot $selectedBot, ?User $user = null): string
    {
        if (!is_null($user)) {
            $this->user = $user;
        }
        if (is_null($selectedBot)) {
            return __('pages.bot_show.bot_notfound');
        }
        $connectedServer = $selectedBot->servers->pluck('name')->toArray();
        $isAdminBot = $selectedBot->username == config('telegram.admin.bot_username');
        $message =
            '<b>' . __('pages.bot_show.name') . '</b> : ' . (empty($selectedBot->name) ? '⛔️' : $selectedBot->name . ($isAdminBot ? ' ⭐️' : '')) . "\n" .
            '<b>' . __('pages.bot_show.username') . '</b> : @' . $selectedBot->username . "\n";
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $message .= '<b>' . __('pages.bot_show.token') . '</b> : ' . (empty($selectedBot->token) ? '⛔️' : $selectedBot->token) . "\n" .
                '<b>' . __('pages.bot_show.status') . '</b> : ' . ($selectedBot->is_active ? __('telegram.active') : __('telegram.inactive')) . "\n";
        }
        if ($isAdminBot) {
            $connectedAdmin = User::query()->whereIn('account_id', config('telegram.admin.user_ids'))->get()->pluck('username')->toArray();
            $message .= '<b>' . __('pages.bot_show.admin_list') . '</b> : ' . (empty($connectedAdmin) ? '⛔️' : "\n@" . implode("\n@", $connectedAdmin)) . "\n";
        } else {
            $creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
            $connectedAdmin = $selectedBot->admins->pluck('username')->toArray();
            $message .= '<b>' . __('pages.bot_show.number_of_user') . '</b> : ' . $selectedBot->users_count . "\n";
            $message .= '<b>' . __('pages.bot_show.admin_list') . '</b> : ' . (empty($connectedAdmin) ? '⛔️' : "\n@" . implode("\n@", $connectedAdmin)) . "\n";
            $message .= '<b>' . __('pages.bot_show.connected_server') . "</b> : " . (empty($connectedServer) ? '⛔️' : "\n" . implode("\n", $connectedServer)) . "\n";
            $message .= '<b>' . __('pages.bot_show.server_selection_type') . "</b> : " . $selectedBot->server_selection->title() . "\n";
            $message .= '<b>' . __('pages.bot_show.credit') . "</b> : " . number_format($selectedBot->credit) . ' ' . $creditCurrency . "\n";
            if ($this->user->accessLevel == AccessLevelEnum::Admin) {
                $message .= '<b>' . __('pages.bot_show.create_fee') . "</b> : " . $selectedBot->create_fee . " %\n";
                $message .= '<b>' . __('pages.bot_show.charge_fee') . "</b> : " . $selectedBot->charge_fee . " %\n";
            }
            $message .= '<b>' . __('pages.bot_show.create_price') . "</b> : " . number_format($selectedBot->create_price) . ' ' . $creditCurrency . " \n";
        }
        return $message;
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedBot)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage);
            $booleanButton = (new BooleanButton())->setPage($botShowPage);
            $doActionButton = (new ActionButton())->setPage($botShowPage);
            $botConnectionPage = (new PageDto())->setPage(BotConnectionPage::class)->setId($this->id);
            $botCreditPage = (new PageDto())->setPage(BotCreditListPage::class)->setId($this->id);
            $botWelcomePage = (new PageDto())->setPage(BotWelcomeMessagePage::class)->setId($this->id);

            if ($this->selectedBot->username != config('telegram.admin.bot_username')) {
                $actionButtons[] =
                    array_merge(
                        $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.create_price'))->setVariableName('cp')->render(),
                        $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.name'))->setVariableName('n')->render()
                    );
                if ($this->user->accessLevel == AccessLevelEnum::Admin) {

                    $actionButtons[] =
                        array_merge(
                            $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.username'))->setVariableName('u')->render(),
                            $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.token'))->setVariableName('t')->render()
                        );
                    $actionButtons[] =
                        array_merge(
                            $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.create_fee'))->setVariableName('f')->render(),
                            $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.charge_fee'))->setVariableName('cf')->render(),
                        );
                }
                $serverSelectionButton = $doActionButton->setTitle(__('pages.change') . __('pages.bot_show.server_selection_type'))->setActionName('sst')
                    ->setValue($this->selectedBot->server_selection->next()->value)->render();
                $changeStatusButton = $booleanButton->setTitle(__('pages.change') . __('pages.bot_show.status'))->setVariableName('a')
                    ->forceHideValue()->setVariableValue($this->selectedBot->is_active)->render();
                if ($this->user->accessLevel == AccessLevelEnum::Admin) {
                    $actionButtons[] = array_merge($serverSelectionButton, $changeStatusButton);
                } else {
                    $actionButtons[] = $serverSelectionButton;
                }
                $actionButtons[] =
                    [(new ChangePageButton())->setTitle(__('pages.bot_show.change_welcome_message'))->setPage($botWelcomePage)->render()];
                if ($this->user->accessLevel == AccessLevelEnum::Admin) {
                    $actionButtons[] = [
                        (new ChangePageButton())->setTitle(__('pages.bot_show.manage_credit'))->setPage($botCreditPage)->render(),
                        (new ChangePageButton())->setTitle(__('pages.bot_show.manage_connection'))->setPage($botConnectionPage)->render()
                    ];
                }
            } else {
                $actionButtons[] = $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.username'))->setVariableName('u')->render();
            }
        }
        return $this->appendNavigationButtons($actionButtons);
    }

    /**
     * @param array $actionButtons
     * @param User|null $user
     * @return bool|string
     */
    public function appendNavigationButtons(array $actionButtons, ?User $user = null): string|bool
    {
        if (!is_null($user)) {
            $this->user = $user;
        }
        return ($this->user->accessLevel == AccessLevelEnum::Admin)
            ? $this->adminNavigationButton($actionButtons)
            : $this->resellerNavigationButton($actionButtons);

    }

    private function adminNavigationButton(array $actionButtons): string|bool
    {
        $botListPage = (new PageDto())->setPage(BotListPage::class);
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $navigationButton = [
            [
                (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
                (new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_list'))->setPage($botListPage)->render(),
            ],
        ];
        return $this->inlineKeyboard(array_merge($actionButtons, $navigationButton));
    }

    private function resellerNavigationButton(array $actionButtons): string|bool
    {
        $mainPage = (new PageDto())->setPage(ResellerMainMenuPage::class);
        $navigationButton = [
            [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()]
        ];
        return $this->inlineKeyboard(array_merge($actionButtons, $navigationButton));
    }

}
