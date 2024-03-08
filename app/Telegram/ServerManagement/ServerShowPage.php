<?php

namespace App\Telegram\ServerManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\BooleanButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Enums\ServerSaleStatusEnum;
use App\Enums\ServerStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\Server;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Services\Server\SupportedPanel\Sanaei;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;

use function App\Telegram\Admin\BotManagement\pp;

class ServerShowPage extends TelegramPage
{
    public string $callBackKey = 'SSh';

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
//            'pc' => __('pages.server_show.prompt.payment_cycle'),
            'pp' => __('pages.server_show.prompt.payment_price'),
            'ii' => __('pages.server_show.prompt.inbound_id'),
            'd' => __('pages.server_show.prompt.domain'),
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

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->selectedServer = Server::query()->where('id', $id)->first();
        if (is_null($this->selectedServer)) {
            return false;
        }
        $variables = [
            'n' => 'name',
            'st' => 'show_title',
            'ad' => 'address',
            'po' => 'port',
            'u' => 'username',
            'ps' => 'password',
            'pa' => 'panel',
            's' => 'status',
            'ss' => 'sale_status',
            'c' => 'connect_to_admin',
//            'pc' => 'payment_cycle',
            'pp' => 'payment_price',
            'ii' => 'inbound_id',
            'd' => 'domain',
        ];
        if (array_key_exists($variableName, $variables)) {
            if ($variableName == 's') {
                if ($this->selectedServer->status == ServerStatusEnum::Active) {
                    $value = ServerStatusEnum::Deactivate->value;
                }
                if ($this->selectedServer->status == ServerStatusEnum::Deactivate) {
                    $value = ($user->accessLevel == AccessLevelEnum::Admin) ? ServerStatusEnum::Disable->value : ServerStatusEnum::Active->value;
                }
                if ($this->selectedServer->status == ServerStatusEnum::Disable) {
                    if ($user->accessLevel != AccessLevelEnum::Admin) {
                        alert(
                            botUsername: $receiverBot->username,
                            accountId: $user->account_id,
                            message: __('pages.server_show.cant_change_status')
                        );
                        return false;
                    }
                    $value = ServerStatusEnum::Active->value;
                }
                if (in_array($this->selectedServer->status, [ServerStatusEnum::WrongData, ServerStatusEnum::TimeOut])) {
                    $value = ServerStatusEnum::Active->value;
                }
                $user->bot()->updateExistingPivot($receiverBot, ['last_state' => null]);
                if ($value == ServerStatusEnum::Active->value && !resolve(AccountService::class)->getInbound($id)) {
                    return false;
                }
            }
            if ($variableName == 'ss') {
                if ($this->selectedServer->sale_status->value == ServerSaleStatusEnum::Deactivate->value) {
                    if($receiverBot->credit <= 0) {
                        alert(
                            botUsername: $receiverBot->username,
                            accountId: $user->account_id,
                            message: __('pages.server_show.credit_not_enough')
                        );
                        return false;
                    }
                }
                $value = ($this->selectedServer->sale_status->value == ServerSaleStatusEnum::Active->value)
                    ? ServerSaleStatusEnum::Deactivate->value
                    : ServerSaleStatusEnum::Active->value;
            }
            if ($variableName == 'pc') {
                $value = $value * 1024 * 1024;
            }
            $this->validate($variables[$variableName], $value);
            $this->selectedServer->update([$variables[$variableName] => $value]);
            if ($variableName == 'ii') {
                $sanaei = (new Sanaei())->setServer($this->selectedServer);
                $sanaei->getInboundData($value, true);
            }
            return true;
        }

        return false;
    }

    /**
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
            'panel' => 'in:sanaei',//,alireza,normal
            'status' => 'string',
            'sale_status' => 'string',
//            'payment_cycle' => 'integer|min:512|max:10240',
            'payment_price' => 'integer',
            'inbound_id' => 'integer',
            'domain' => 'string',
        ];
        $validator = Validator::make([$fieldName => $value], [
            array_filter($validateRule, function ($k) use ($fieldName) {
                return $k == $fieldName;
            }, ARRAY_FILTER_USE_KEY),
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
     * @return true
     */
    public function deleteServer(User $user, $receiverBot, ?string $id, $callbackQueryId): bool
    {
        $selectedBot = Bot::query()->where('id', $id)->withCount('users')->first();
        try {
            if ($selectedBot->users_count > 0) {
                alert(
                    botUsername: $receiverBot->username,
                    accountId: $user->account_id,
                    message: __('pages.server_show.delete_limitation', ['user_num' => $selectedBot->users_count])
                );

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
                '<b>' . __('pages.server_show.name') . '</b> : <code>' . (empty($this->selectedServer->name) ? '⛔️' : $this->selectedServer->name) . "</code>\n" .
                '<b>' . __('pages.server_show.show_title') . '</b> : <code>' . (empty($this->selectedServer->show_title) ? '⛔️' : $this->selectedServer->show_title) . "</code>\n" .
                '<b>' . __('pages.server_show.inbound_id') . "</b> :\n<code>" . (empty($this->selectedServer->inbound_id) ? '⛔️' : $this->selectedServer->inbound_id) . "</code>\n" .
                '<b>' . __('pages.server_show.address') . '</b> : <code>' . (empty($this->selectedServer->address) ? '⛔️' : $this->selectedServer->address) . "</code>\n" .
                '<b>' . __('pages.server_show.domain') . '</b> : <code>' . (empty($this->selectedServer->domain) ? '⛔️' : $this->selectedServer->domain) . "</code>\n" .
                '<b>' . __('pages.server_show.port') . '</b> : <code>' . (empty($this->selectedServer->port) ? '⛔️' : $this->selectedServer->port) . "</code>\n" .
                '<b>' . __('pages.server_show.panel') . '</b> : <code>' . (empty($this->selectedServer->panel) ? '⛔️' : $this->selectedServer->panel) . "</code>\n" .
                '<b>' . __('pages.server_show.username') . '</b> : <code>' . (empty($this->selectedServer->username) ? '⛔️' : $this->selectedServer->username) . "</code>\n" .
                '<b>' . __('pages.server_show.password') . '</b> : <code>' . (empty($this->selectedServer->password) ? '⛔️' : maskText($this->selectedServer->password, 1)) . "</code>\n" .
                '<b>' . __('pages.server_show.status') . '</b> : <code>' . $this->selectedServer->status->title() . "</code>\n" .
                '<b>' . __('pages.server_show.sale_status') . '</b> : <code>' . $this->selectedServer->sale_status->title() . "</code>\n" .
//                '<b>' . __('pages.server_show.payment_cycle') . "</b> :\n<code>" . (empty($this->selectedServer->payment_cycle) ? '⛔️' : formatBytes($this->selectedServer->payment_cycle)) . "</code>\n" .
                '<b>' . __('pages.server_show.payment_price') . '</b> : <code>' . (empty($this->selectedServer->payment_price) ? '⛔️' : number_format($this->selectedServer->payment_price)) . ' تومان ' . "</code>\n";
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
                )
            ];
            $buttonTitle = match ($this->selectedServer->status) {
                ServerStatusEnum::Active => ServerStatusEnum::Deactivate->title(),
                ServerStatusEnum::Deactivate => ($this->user->accessLevel == AccessLevelEnum::Admin) ? ServerStatusEnum::Disable->title() : ServerStatusEnum::Active->title(),
                ServerStatusEnum::Disable => ($this->user->accessLevel == AccessLevelEnum::Admin) ? ServerStatusEnum::Active->title() : __('pages.server_show.activation'),
                ServerStatusEnum::WrongData, ServerStatusEnum::TimeOut => ServerStatusEnum::Active->title(),
            };
            $buttonTitle .= ' ' . __('telegram.doing');
            $actionButtons[] = $promptButton->setTitle(__('pages.edit') . __('pages.server_show.domain'))->setVariableName('d')->render();
            $actionButtons[] = $booleanButton->setTitle($buttonTitle)->setVariableName('s')->setVariableValue(1)->render();
            $actionButtons[] = $booleanButton->setTitle(__('pages.server_show.sale_status_title'))->setVariableName('ss')->setVariableValue(1)->render();
            /*$actionButtons[] = array_merge(
                $promptButton->setTitle(__('pages.edit') . __('pages.server_show.payment_cycle'))->setVariableName('pc')->render(),
                $promptButton->setTitle(__('pages.edit') . __('pages.server_show.payment_price'))->setVariableName('pp')->render()
            );*/
            $actionButtons[] = $promptButton->setTitle(__('pages.edit') . __('pages.server_show.payment_price'))->setVariableName('pp')->render();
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
}
