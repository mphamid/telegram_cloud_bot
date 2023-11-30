<?php

namespace App\Telegram\Admin\ServerManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Jobs\TelegramDeleteMessageJob;
use App\Models\Bot;
use App\Models\Server;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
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
            'ip' => __('pages.server_show.prompt.ip_address'),
            'po' => __('pages.server_show.prompt.port'),
            'u' => __('pages.server_show.prompt.username'),
            'ps' => __('pages.server_show.prompt.password'),
            'pa' => __('pages.server_show.prompt.panel'),
            'c' => __('pages.server_show.prompt.connect_to_admin')
        ];
    }

    public function process(User $user, $connectedBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->connectedBot = $connectedBot;
        $this->getWebhookUpdate($connectedBot->username);
        $this->reply($messageId);
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $connectedBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->selectedServer = Server::query()->where('id', $id)->first();
        if (is_null($this->selectedServer)) {
            return false;
        }
        if ($variableName == 'c') {
            return $this->connectToBot($user, $connectedBot, $this->selectedServer, $value);
        }
        $variables = [
            'n' => 'name',
            'ip' => 'ip_address',
            'po' => 'port',
            'u' => 'username',
            'ps' => 'password',
            'pa' => 'panel',
            'a' => 'is_active',
            'c' => 'connect_to_admin'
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
            'ip_address' => 'ip',
            'port' => 'int',
            'username' => 'min:3',
            'password' => 'min:3',
            'panel' => 'in:sanaei,alireza,normal',
            'is_active' => 'bool',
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
     * @param $connectedBot
     * @param string|null $id
     * @param $callbackQueryId
     * @return true
     */
    public function deleteServer(User $user, $connectedBot, ?string $id, $callbackQueryId): bool
    {
        $selectedBot = Bot::query()->where('id', $id)->withCount('users')->first();
        try {
            if ($selectedBot->users_count > 0) {
                $message = Telegram::bot($connectedBot->username)->sendMessage([
                    'chat_id' => $user->account_id,
                    'parse_mode' => 'HTML',
                    'text' => __('pages.server_show.delete_limitation', ['user_num' => $selectedBot->users_count])
                ]);
                dispatch(new TelegramDeleteMessageJob($connectedBot->username, $user->account_id, $message->get('message_id')))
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

            return __('pages.server_show.main', [
                'serverName' => $this->selectedServer->name,
                'connectedBots' => !empty($connectedBotUsername) ? '@' . implode("\n@", $connectedBotUsername) : ''
            ]);
        }
    }

    protected function keyboard()
    {
        $actionButtons = [];
        if (!is_null($this->selectedServer)) {
            $botShowPage = (new PageDto())->setPage(self::class)->setId($this->id);
            $promptButton = (new PromptButton())->setPage($botShowPage)->forceShowValue();
            $booleanButton = (new BooleanButton())->setPage($botShowPage);
            $actionButton = (new ActionButton())->setPage($botShowPage);
            $actionButtons = [
                $promptButton->setTitle(__('pages.server_show.name'))->setVariableName('n')->setVariableValue($this->selectedServer->name)->render(),
                $promptButton->setTitle(__('pages.server_show.ip_address'))->setVariableName('ip')->setVariableValue($this->selectedServer->ip_address)->render(),
                $promptButton->setTitle(__('pages.server_show.port'))->setVariableName('po')->setVariableValue($this->selectedServer->port)->render(),
                $promptButton->setTitle(__('pages.server_show.username'))->setVariableName('u')->setVariableValue($this->selectedServer->username)->render(),
                $promptButton->setTitle(__('pages.server_show.password'))->setVariableName('ps')->setVariableValue($this->selectedServer->password)->render(),
                $promptButton->setTitle(__('pages.server_show.panel'))->setVariableName('pa')->setVariableValue($this->selectedServer->panel)->render(),
                $booleanButton->setTitle(__('pages.server_show.status'))->setVariableName('a')->setVariableValue($this->selectedServer->is_active)->render(),
                $promptButton->setTitle(__('pages.server_show.connect_to_bot'))->setVariableName('c')->setVariableValue(null)->forceShowValue(false)->render(),
                $actionButton->setTitle(__('pages.server_show.delete_server'))->setActionName('d')->render(),
            ];
        }
        $botListPage = (new PageDto())->setPage(ServerListPage::class);
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $navigationButton = [
            [(new ChangePageButton())->setTitle(__('pages.server_show.back_to_server_list'))->setPage($botListPage)->render()],
            [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render()],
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

    private function connectToBot(User $user, $connectedBot, Server $selectedServer, ?string $value)
    {
    }

}
