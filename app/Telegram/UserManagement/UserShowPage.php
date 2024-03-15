<?php

namespace App\Telegram\UserManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Services\Account\AccountRepository;
use App\Services\Wallet\WalletRepository;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\ClientMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use App\Telegram\Wallet\UserWalletPage;

class UserShowPage extends TelegramPage
{
    public string $callBackKey = 'US';

    private ?User $userQuery;

    private ?string $id;

    public function __construct()
    {
        $this->variableMessage = [
            'f' => __('pages.user_management.prompt.firstname'),
            'l' => __('pages.user_management.prompt.lastname'),
            'm' => __('pages.user_management.prompt.mobile'),
            'e' => __('pages.user_management.prompt.email'),
        ];
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller, AccessLevelEnum::Client];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->user = $user;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->userQuery = User::query()->where('id', $id)->first();
        if (is_null($this->userQuery)) {
            return false;
        }

        $variables = ['f' => 'first_name', 'l' => 'last_name', 'm' => 'mobile', 'e' => 'email'];
        if (array_key_exists($variableName, $variables)) {
            $this->userQuery->update([$variables[$variableName] => $value]);

            return true;
        }

        return false;
    }

    protected function replyMessage(): string
    {
        $botId = $this->receiverBot->id;
        $userQuery = $this->user->accessLevel == AccessLevelEnum::Admin ?
            User::query()->where('id', $this->id)->withCount(['accounts']) :
            User::query()->where('id', $this->id)->withCount(['accounts' => function ($query) use ($botId) {
                $query->where('bot_id', $botId);
            }]);
        $this->userQuery = $userQuery->first();

        return $this->userDetail($this->userQuery);
    }

    public function userDetail(?User $userQuery): string
    {
        if (is_null($userQuery)) {
            return __('pages.user_management.user_not_found');
        }
        $wallet = resolve(WalletRepository::class)->getUserWallet($this->receiverBot, $userQuery);
        $message =
            '<b>' . __('pages.user_management.field.account_id') . '</b> : <code>' . (empty($userQuery->account_id) ? '⛔️' : $userQuery->account_id) . "</code>\n" .
            '<b>' . __('pages.user_management.field.username') . '</b> : <code>' . (empty($userQuery->username) ? '⛔️' : $userQuery->username) . "</code>\n" .
            '<b>' . __('pages.user_management.field.firstname') . '</b> : ' . (empty($userQuery->first_name) ? '⛔️' : $userQuery->first_name) . "\n" .
            '<b>' . __('pages.user_management.field.lastname') . '</b> : ' . (empty($userQuery->last_name) ? '⛔️' : $userQuery->last_name) . "\n" .
            '<b>' . __('pages.user_management.field.mobile') . '</b> : ' . (empty($userQuery->mobile) ? '⛔️' : $userQuery->mobile) . "\n" .
            '<b>' . __('pages.user_management.field.email') . '</b> : ' . (empty($userQuery->email) ? '⛔️' : $userQuery->email) . "\n" .
            '<b>' . __('pages.user_management.field.account_number') . '</b> : ' . (intval($userQuery->accounts_count)) . "\n";
        $message .= '<b>' . __('client_pages.user_wallet.wallet_balance') . "</b> : <code>" . number_format($wallet->balance) . "</code>\n";
        $message .= '<b>' . __('client_pages.user_wallet.wallet_block_balance') . "</b> : <code>" . number_format($wallet->blocked_balance) . "</code>\n";

        if (!empty($this->receiverBot)) {
            $userBot = $userQuery->bot()->where('username', $this->receiverBot->username)->first();
            $message .= '<b>' . __('pages.user_management.field.status') . "</b> : <code>" . ($userBot->pivot->is_active ? __('telegram.active') : __('telegram.inactive')) . "</code>\n";
        }

        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $message .= '<b>' . __('pages.user_management.connected_bots') . "</b> : \n" . (empty($userQuery->bot) ? '⛔️' : '@' . implode("\n@", $userQuery->bot->pluck('username')->toArray())) . "\n";
        }

        return $message;
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'bu' => 'blockUserAndAccounts',
            'ubu' => 'unblockUserAndAccounts'
        };
    }

    public function blockUserAndAccounts(RunActionRequestDto $requestDto): bool
    {
        return $this->changeStatus($requestDto, false);
    }

    public function unblockUserAndAccounts(RunActionRequestDto $requestDto): bool
    {
        return $this->changeStatus($requestDto, true);
    }

    public function changeStatus(RunActionRequestDto $requestDto, $status): bool
    {
        $user = User::query()->where('id', $requestDto->getValue())->first();
        $pivotUpdateArray = [
            'is_active' => $status,
        ];
        $receiverBot = $requestDto->getReceiverBot();
        $user->bot()->updateExistingPivot($receiverBot, $pivotUpdateArray);
        $accountService = resolve(AccountRepository::class);
        $accounts = $user->accounts()->with(['bot', 'user', 'server'])
            ->where('bot_id', $receiverBot->bot_id)
            ->where('is_active', !$status)
            ->get();
        foreach ($accounts as $account) {
            $accountService->changeAccountStatus($account, $status);
        }

        return true;
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->userQuery)) {
            $userShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($userShowPage);
            $actionButtons = [
                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.user_management.field.lastname'))->setVariableName('l')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.user_management.field.firstname'))->setVariableName('f')->render()
                ),
                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.user_management.field.email'))->setVariableName('e')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.user_management.field.mobile'))->setVariableName('m')->render()
                ),
            ];
            if ($this->user->accessLevel == AccessLevelEnum::Reseller) {
                $page = (new PageDto())->setPage(UserWalletPage::class)->setId($this->userQuery->id);
                $actionButtons[] = [
                    (new ChangePageButton())->setPage($page)->setTitle(__('client_pages.manage_wallet'))->render()
                ];
                $userQuery = User::query()->where('id', $this->id)->first();
                $userBot = $userQuery->bot()->where('username', $this->receiverBot->username)->first();
                $actionBut = (new ActionButton())->setPage($userShowPage)->setValue($userQuery->id);
                if ($userBot->pivot->is_active) {
                    $actionButtons[] = $actionBut->setActionName('bu')
                        ->setTitle(__('client_pages.block_account'))->render();
                } else {
                    $actionButtons[] = $actionBut->setActionName('ubu')
                        ->setTitle(__('client_pages.unblock_account'))->render();
                }
            }
        }

        return $this->appendNavigationButtons($actionButtons);
    }

    public function appendNavigationButtons(array $actionButtons): string|bool
    {
        $mainMenu = match ($this->user->accessLevel) {
            AccessLevelEnum::Admin => (new PageDto())->setPage(AdminMainMenuPage::class),
            AccessLevelEnum::Reseller => (new PageDto())->setPage(ResellerMainMenuPage::class),
            AccessLevelEnum::Client => (new PageDto())->setPage(ClientMainMenuPage::class)
        };

        if ($this->user->accessLevel == AccessLevelEnum::Client) {
            $navigationButton = [
                [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainMenu)->render()],
            ];
        } else {
            $userManagementPage = (new PageDto())->setPage(UserManagementPage::class);
            $navigationButton = [
                [
                    (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainMenu)->render(),
                    (new ChangePageButton())->setTitle(__('pages.user_management.back_to_user_management'))->setPage($userManagementPage)->render(),
                ],
            ];
        }

        return $this->inlineKeyboard(array_merge($actionButtons, $navigationButton));
    }
}
