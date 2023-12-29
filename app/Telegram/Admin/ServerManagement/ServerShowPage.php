<?php

namespace App\Telegram\Admin\ServerManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\Server;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use App\Telegram\Reseller\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;
use Telegram\Bot\Laravel\Facades\Telegram;
use function App\Telegram\Admin\BotManagement\pp;

class ServerShowPage extends TelegramPage
{
    public string $callBackKey = "SSh";
    private ?Server $selectedServer;
    private ?string $id;

    public function __construct()
    {
        $this->variableMessage = [
            'n' => __('pages.server_show.prompt.name'),
            'st' => __('pages.server_show.prompt.show_title'),
            'ad' => __('pages.server_show.prompt.address'),
            'po' => __('pages.server_show.prompt.port'),
            'u' => __('pages.server_show.prompt.username'),
            'ps' => __('pages.server_show.prompt.password'),
            'pa' => __('pages.server_show.prompt.panel'),
            'c' => __('pages.server_show.prompt.connect_to_admin'),
            'pc' => __('pages.server_show.prompt.payment_cycle'),
            'pp' => __('pages.server_show.prompt.payment_price'),
            'ii' => __('pages.server_show.prompt.inbound_id')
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

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->selectedServer = Server::query()->where('id', $id)->first();
        if (is_null($this->selectedServer)) {
            return false;
        }
        if ($variableName == 'c') {
            return $this->connectToBot($user, $receiverBot, $this->selectedServer, $value);
        }
        $variables = [
            'n' => 'name',
            'st' => 'show_title',
            'ad' => 'address',
            'po' => 'port',
            'u' => 'username',
            'ps' => 'password',
            'pa' => 'panel',
            'a' => 'is_active',
            'c' => 'connect_to_admin',
            'pc' => 'payment_cycle',
            'pp' => 'payment_price',
            'ii' => 'inbound_id'
        ];
        if (array_key_exists($variableName, $variables)) {
            if ($variableName == 'a') {
                $value = boolval($value);
            }
            $this->validate($variables[$variableName], $value);
            $this->selectedServer->update([$variables[$variableName] => $value]);
            return true;
        }
        return false;
    }

    /**
     * @param $fieldName
     * @param $value
     * @return void
     * @throws Exception
     */
    private function validate($fieldName, $value): void
    {
        $validateRule = [
            'name' => 'min:3',
            'show_title' => 'min:3',
            'address' => 'string',
            'port' => 'int',
            'username' => 'min:3',
            'password' => 'min:3',
            'panel' => 'in:sanaei,alireza,normal',
            'is_active' => 'bool',
            'payment_cycle' => 'integer|min:512|max:10240',
            'payment_price' => 'integer',
            'inbound_id' => 'integer',
        ];
        $validator = Validator::make([$fieldName => $value], [
            array_filter($validateRule, function ($k) use ($fieldName) {
                return $k == $fieldName;
            }, ARRAY_FILTER_USE_KEY)
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'd' => 'deleteServer',
            default => $getActionName
        };
    }

    /**
     * @param User $user
     * @param $receiverBot
     * @param string|null $id
     * @param $callbackQueryId
     * @return true
     */
    public function deleteServer(User $user, $receiverBot, ?string $id, $callbackQueryId): bool
    {
        $selectedBot = Bot::query()->where('id', $id)->withCount('users')->first();
        try {
            if ($selectedBot->users_count > 0) {
                $message = Telegram::bot($receiverBot->username)->sendMessage([
                    'chat_id' => $user->account_id,
                    'parse_mode' => 'HTML',
                    'text' => __('pages.server_show.delete_limitation', ['user_num' => $selectedBot->users_count])
                ]);
                dispatch(new TelegramDeleteMessageJob($receiverBot->username, $user->account_id, $message->get('message_id')))
                    ->delay(now()->addSeconds(15))->onQueue('telegram');

                return false;
            }
            $selectedBot->delete();
            return true;
        } catch (Exception $exception) {

        }
        return true;
    }

    protected function replyMessage(): string
    {
        $this->selectedServer = Server::query()->with('bots')->where('id', $this->id)->first();
        if (is_null($this->selectedServer)) {
            return __('pages.server_show.server_notfound');
        } else {
            $connectedBotUsername = $this->selectedServer->bots->pluck('username')->toArray();

            $message =
                '<b>' . __('pages.server_show.name') . '</b> : ' . (empty($this->selectedServer->name) ? '⛔️' : $this->selectedServer->name) . "\n" .
                '<b>' . __('pages.server_show.show_title') . '</b> : ' . (empty($this->selectedServer->show_title) ? '⛔️' : $this->selectedServer->show_title) . "\n" .
                '<b>' . __('pages.server_show.inbound_id') . '</b> : ' . (empty($this->selectedServer->inbound_id) ? '⛔️' : $this->selectedServer->inbound_id) . "\n" .
                '<b>' . __('pages.server_show.address') . '</b> : ' . (empty($this->selectedServer->address) ? '⛔️' : $this->selectedServer->address) . "\n" .
                '<b>' . __('pages.server_show.port') . '</b> : ' . (empty($this->selectedServer->port) ? '⛔️' : $this->selectedServer->port) . "\n" .
                '<b>' . __('pages.server_show.panel') . '</b> : ' . (empty($this->selectedServer->panel) ? '⛔️' : $this->selectedServer->panel) . "\n" .
                '<b>' . __('pages.server_show.username') . '</b> : ' . (empty($this->selectedServer->username) ? '⛔️' : $this->selectedServer->username) . "\n" .
                '<b>' . __('pages.server_show.password') . '</b> : ' . (empty($this->selectedServer->password) ? '⛔️' : $this->selectedServer->password) . "\n" .
                '<b>' . __('pages.server_show.status') . '</b> : ' . ($this->selectedServer->is_active ? __('telegram.active') : __('telegram.inactive')) . "\n" .
                '<b>' . __('pages.server_show.payment_cycle') . "</b> :\n" . (empty($this->selectedServer->payment_cycle) ? '⛔️' : $this->selectedServer->payment_cycle . ' MB (' . $this->convertToGig($this->selectedServer->payment_cycle) . ' GB)') . "\n" .
                '<b>' . __('pages.server_show.payment_price') . '</b> : ' . (empty($this->selectedServer->payment_price) ? '⛔️' : number_format($this->selectedServer->payment_price)) . "تومان \n";
            if ($this->user->accessLevel == AccessLevelEnum::Admin) {
                $message .= '<b>' . __('pages.server_show.connect_to_bots') . '</b> : ' .
                    (empty($connectedBotUsername) ? '⛔️' : "\n@" . implode("\n@", $connectedBotUsername));
            }

            return $message;
        }
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedServer)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage);
            $booleanButton = (new BooleanButton())->setPage($botShowPage)->forceHideValue();
            $actionButtons = [
                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.name'))->setVariableName('n')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.address'))->setVariableName('ad')->render()
                ),
                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.port'))->setVariableName('po')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.panel'))->setVariableName('pa')->render()
                ),
                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.username'))->setVariableName('u')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.password'))->setVariableName('ps')->render()
                ),

                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.inbound_id'))->setVariableName('ii')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.show_title'))->setVariableName('st')->render()
                ),

                $booleanButton->setTitle(__('pages.change') . __('pages.server_show.status'))->setVariableName('a')
                    ->setVariableValue($this->selectedServer->is_active)->render(),

                array_merge(
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.payment_cycle'))->setVariableName('pc')->render(),
                    $promptButton->setTitle(__('pages.edit') . __('pages.server_show.payment_price'))->setVariableName('pp')->render()
                ),
            ];
        }
        $botListPage = (new PageDto())->setPage(ServerListPage::class);
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $mainMenu = (new PageDto())->setPage(AdminMainMenuPage::class);
        } else {
            $mainMenu = (new PageDto())->setPage(ResellerMainMenuPage::class);
        }

        $navigationButton = [
            [(new ChangePageButton())->setTitle(__('pages.server_show.back_to_server_list'))->setPage($botListPage)->render()],
            [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainMenu)->render()],
        ];
        return $this->inlineKeyboard(array_merge($actionButtons, $navigationButton));
    }

    private function pp($arr)
    {
        $retStr = '';
        if (is_array($arr)) {
            foreach ($arr as $key => $val) {
                if (is_array($val)) {
                    $retStr .= $key . ' => ' . pp($val) . "\n";
                } else {
                    $retStr .= $key . ' => ' . $val . "\n";
                }
            }
        }
        return $retStr;
    }

    private function connectToBot(User $user, $receiverBot, Server $selectedServer, ?string $value)
    {
    }

    private function convertToGig(int $payment_cycle): int
    {
        return $payment_cycle / 1024;
    }

}
