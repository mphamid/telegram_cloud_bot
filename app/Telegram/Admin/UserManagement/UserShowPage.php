<?php

namespace App\Telegram\Admin\UserManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Client\ClientMainMenuPage;
use App\Telegram\Reseller\ResellerMainMenuPage;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Telegram\Bot\FileUpload\InputFile;
use Telegram\Bot\Laravel\Facades\Telegram;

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

    public function send(RunActionRequestDto $request)
    {
        $file = QrCode::format('png')->size(300)->generate('Make me into a QrCode!', 'test.png');
        Telegram::bot($request->getReceiverBot()->username)->sendPhoto(
            [
                'chat_id' => $user->account_id,                      // int|string       - Required. Unique identifier for the target chat or username of the target channel (in the format "@channelusername")
                'photo' => (new InputFile('test.png')),  // InputFile|string - Required. Photo to send. Pass a file_id as String to send a photo that exists on the Telegram servers (recommended), pass an HTTP URL as a String for Telegram to get a photo from the Internet, or upload a new photo using multipart/form-data.
                'caption' => 'تنظیمات اتصال',                      // string           - (Optional). Photo caption (may also be used when resending photos by file_id), 0-200 characters
                //            'parse_mode'                  => '',                      // string           - (Optional). Send Markdown or HTML, if you want Telegram apps to show bold, italic, fixed-width text or inline URLs in the media caption.
                //            'caption_entities'            => '',                      // array            - (Optional). List of special entities that appear in the caption, which can be specified instead of parse_mode
                //            'disable_notification'        => '',                      // bool             - (Optional). Sends the message silently. iOS users will not receive a notification, Android users will receive a notification with no sound.
                'protect_content' => true,                      // bool             - (Optional). Protects the contents of the sent message from forwarding and saving
                //            'reply_to_message_id'         => '',                      // int              - (Optional). If the message is a reply, ID of the original message
                //            'allow_sending_without_reply' => '',                      // bool       - (Optional). Pass True, if the message should be sent even if the specified replied-to message is not found
                //            'reply_markup'                => '',                      // string           - (Optional). Additional interface options. A JSON-serialized object for an inline keyboard, custom reply keyboard, instructions to remove reply keyboard or to force a reply from the user.
            ]
        );
    }

    protected function replyMessage(): string
    {
        $botId = $this->receiverBot->id;
        $this->userQuery = User::query()
            ->with('wallets', function ($query) use ($botId) {
                $query->where('bot_id', $botId);
            })
            ->where('id', $this->id);
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $this->userQuery = User::query()->withCount(['accounts']);
        } else {
            $this->userQuery = User::query()->withCount(['accounts' => function ($query) use ($botId) {
                $query->where('bot_id', $botId);
            }]);
        }

        return $this->userDetail($this->userQuery->first());
    }

    public function userDetail(?User $userQuery): string
    {
        if (is_null($userQuery)) {
            return __('pages.user_management.user_not_found');
        }
        $message =
            '<b>' . __('pages.user_management.field.account_id') . '</b> : ' . (empty($userQuery->account_id) ? '⛔️' : $userQuery->account_id) . "\n" .
            '<b>' . __('pages.user_management.field.username') . '</b> : ' . (empty($userQuery->username) ? '⛔️' : $userQuery->username) . "\n" .
            '<b>' . __('pages.user_management.field.firstname') . '</b> : ' . (empty($userQuery->first_name) ? '⛔️' : $userQuery->first_name) . "\n" .
            '<b>' . __('pages.user_management.field.lastname') . '</b> : ' . (empty($userQuery->last_name) ? '⛔️' : $userQuery->last_name) . "\n" .
            '<b>' . __('pages.user_management.field.mobile') . '</b> : ' . (empty($userQuery->mobile) ? '⛔️' : $userQuery->mobile) . "\n" .
            '<b>' . __('pages.user_management.field.email') . '</b> : ' . (empty($userQuery->email) ? '⛔️' : $userQuery->email) . "\n" .
            '<b>' . __('pages.user_management.field.account_number') . '</b> : ' . (empty($userQuery->accounts_count) ? '⛔️' : $userQuery->accounts_count) . "\n" .
            '<b>' . __('pages.user_management.field.wallet_amount') . '</b> : ' . (empty($userQuery->wallets->balance) ? '⛔️' : $userQuery->wallets->balance) . "\n";
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $message .= '<b>' . __('pages.user_management.connected_bots') . "</b> : \n" . (empty($userQuery->bot) ? '⛔️' : '@' . implode("\n@", $userQuery->bot->pluck('username')->toArray())) . "\n";
        }

        return $message;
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
            //            $userPaymentPage = (new PageDto())->setPage(UserPaymentPage::class)->setId($this->id);
            //            $userWalletPage = (new PageDto())->setPage(UserWalletPage::class)->setId($this->id);
            //            $actionButtons[] = [(new ChangePageButton())->setTitle(__('pages.user_management.user_payments'))->setPage($userPaymentPage)->render()];
            //            $actionButtons[] = [(new ChangePageButton())->setTitle(__('pages.user_management.user_wallet_manager'))->setPage($userWalletPage)->render()];
            /*$actionButtons[] = (new ActionButton())->setTitle('دریافت تصویر')
                ->setPage($userShowPage)
                ->setActionName('send')->render();*/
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
