<?php

namespace App\Telegram\BotManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\ServerSelectionType;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Cache;

class BotShowPage extends TelegramPage
{
    public string $callBackKey = 'BS';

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
            'ufc' => __('pages.bot_show.prompt.user_first_credit'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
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

        if ($this->selectedBot->id == $receiverBot->id && !in_array($variableName, ['n', 'cp', 'ufc'])) {
            return $this->SameBotError($receiverBot, $user);
        }
        $variables = ['n' => 'name', 'u' => 'username', 't' => 'token', 'a' => 'is_active', 'f' => 'create_fee', 'cf' => 'charge_fee', 'cp' => 'create_price', 'ufc' => 'user_first_credit'];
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

            if ($variableName == 't') {
                Cache::rememberForever('botCount', function () {
                    return Bot::query()->where('token', '<>', '')->count();
                });
            }
            return true;
        }

        return false;
    }

    /**
     * @return false
     */
    public function SameBotError($receiverBot, User $user): bool
    {
        try {
            alert(
                botUsername: $receiverBot->username,
                accountId: $user->account_id,
                message: __('pages.bot_show.can_not_edit_current_bot')
            );

        } catch (Exception $exception) {

        }

        return false;
    }

    protected function replyMessage(): string
    {
        $this->selectedBot = Bot::query()->with('servers')->withCount('users')->where('username', $this->id)->first();

        return $this->botDetail($this->selectedBot);
    }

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
            '<b>' . __('pages.bot_show.name') . '</b> : <code>' . (empty($selectedBot->name) ? '⛔️' : $selectedBot->name . ($isAdminBot ? ' ⭐️' : '')) . "</code>\n" .
            '<b>' . __('pages.bot_show.username') . '</b> : <code>@' . $selectedBot->username . "</code>\n";
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $message .= '<b>' . __('pages.bot_show.token') . '</b> : <code>' . (empty($selectedBot->token) ? '⛔️' : maskText($selectedBot->token)) . "</code>\n" .
                '<b>' . __('pages.bot_show.status') . '</b> : <code>' . ($selectedBot->is_active ? __('telegram.active') : __('telegram.inactive')) . "</code>\n";
        }
        if ($isAdminBot) {
            $connectedAdmin = User::query()->whereIn('account_id', config('telegram.admin.user_ids'))->get()->pluck('username')->toArray();
            $message .= '<b>' . __('pages.bot_show.admin_list') . '</b> : <code>' . (empty($connectedAdmin) ? '⛔️' : "\n@" . implode("\n@", $connectedAdmin)) . "</code>\n";
        } else {
            $creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
            $connectedAdmin = $selectedBot->admins->pluck('username')->toArray();
            $message .= '<b>' . __('pages.bot_show.number_of_user') . '</b> : <code>' . $selectedBot->users_count . "</code>\n";
            $message .= '<b>' . __('pages.bot_show.admin_list') . '</b> : <code>' . (empty($connectedAdmin) ? '⛔️' : "\n@" . implode("\n@", $connectedAdmin)) . "</code>\n";
            $message .= '<b>' . __('pages.bot_show.connected_server') . '</b> : <code>' . (empty($connectedServer) ? '⛔️' : "\n" . implode("\n", $connectedServer)) . "</code>\n";
            $message .= '<b>' . __('pages.bot_show.server_selection_type') . '</b> : <code>' . $selectedBot->server_selection->title() . "</code>\n";
            $message .= '<b>' . __('pages.bot_show.credit') . '</b> : <code>' . number_format($selectedBot->credit) . ' ' . $creditCurrency . "</code>\n";
            if ($this->user->accessLevel == AccessLevelEnum::Admin) {
                $message .= '<b>' . __('pages.bot_show.create_fee') . '</b> : <code>' . $selectedBot->create_fee . " %</code>\n";
                $message .= '<b>' . __('pages.bot_show.charge_fee') . '</b> : <code>' . $selectedBot->charge_fee . " %</code>\n";
            }
            $message .= '<b>' . __('pages.bot_show.create_price') . '</b> : <code>' . number_format($selectedBot->create_price) . ' ' . $creditCurrency . "</code>\n";
            $message .= '<b>' . __('pages.bot_show.user_first_credit') . '</b> : <code>' . number_format($selectedBot->user_first_credit) . ' ' . $creditCurrency . "</code>\n";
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
            $botPaymentListPage = (new PageDto())->setPage(BotPaymentListPage::class)->setId($this->id);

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
                $actionButtons[] = $promptButton->setTitle(__('pages.change') . __('pages.bot_show.user_first_credit'))->setVariableName('ufc')
                    ->render();
                $actionButtons[] =
                    [(new ChangePageButton())->setTitle(__('pages.bot_show.change_welcome_message'))->setPage($botWelcomePage)->render()];
                $actionButtons[] =
                    [(new ChangePageButton())->setTitle(__('pages.bot_show.payment_method_settings'))->setPage($botPaymentListPage)->render()];
                if ($this->user->accessLevel == AccessLevelEnum::Admin) {
                    $actionButtons[] = [
                        (new ChangePageButton())->setTitle(__('pages.bot_show.manage_credit'))->setPage($botCreditPage)->render(),
                        (new ChangePageButton())->setTitle(__('pages.bot_show.manage_connection'))->setPage($botConnectionPage)->render(),
                    ];
                }
            } else {
                $actionButtons[] = $promptButton->setTitle(__('pages.edit') . __('pages.bot_show.username'))->setVariableName('u')->render();
            }
        }

        return $this->appendNavigationButtons($actionButtons);
    }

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
            [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()],
        ];

        return $this->inlineKeyboard(array_merge($actionButtons, $navigationButton));
    }
}
