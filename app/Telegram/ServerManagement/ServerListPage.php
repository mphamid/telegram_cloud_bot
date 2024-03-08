<?php

namespace App\Telegram\ServerManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\Enums\ServerSaleStatusEnum;
use App\Enums\ServerStatusEnum;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\Server;
use App\Models\User;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;

class ServerListPage extends TelegramPage
{
    public string $callBackKey = 'SL';

    public function __construct()
    {
        $this->variableMessage['add_new_server'] = __('pages.server_list.please_enter_server_title');
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $this->user = $user;
        $this->receiverBot = $receiverBot;

        return match ($variableName) {
            'add_new_server' => $this->addNewServer($value),
            default => false
        };
    }

    /**
     * @throws Exception
     */
    public function addNewServer(?string $value): bool
    {
        $validator = Validator::make(['server_title' => $value], [
            'server_title' => 'string|min:3',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        $selectedServer = Server::query()->create([
            'name' => $value,
            'show_title' => $value,
            'payment_cycle' => config('telegram.payment_cycle'),
            'payment_price' => 100000,
            'ip_address' => '',
            'port' => 0,
            'username' => '',
            'password' => '',
            'panel' => '',
            'status' => ServerStatusEnum::Deactivate->value,
            'sale_status' => ServerSaleStatusEnum::Deactivate->value]);
        $botUsername = $this->receiverBot->username;
        if ($botUsername != config('telegram.admin.bot_username')) {
            $selectedBot = Bot::query()->where('username', $botUsername)->first();
            if (is_null($selectedBot)) {
                return false;
            }
            $selectedBot->servers()->syncWithoutDetaching($selectedServer);
        }

        return (bool)$selectedServer;
    }

    protected function replyMessage(): string
    {
        return __('pages.server_list.main');
    }

    protected function keyboard()
    {
        $allServer = Server::query();
        $botUsername = $this->receiverBot->username;
        if ($botUsername != config('telegram.admin.bot_username')) {
            $allServer->whereHas('bots', function ($query) use ($botUsername) {
                return $query->where('username', $botUsername);
            });
        }
        $arrayIndex = 0;
        $buttonArray[$arrayIndex++] = [
            (new TitleButton())->setTitle(__('pages.server_show.domain'))->render(),
            (new TitleButton())->setTitle(__('pages.server_show.panel'))->render(),
            (new TitleButton())->setTitle(__('pages.server_show.status'))->render(),
            (new TitleButton())->setTitle(__('pages.server_show.name'))->render(),
        ];
        /** @var Server $server */
        foreach ($allServer->get() as $index => $server) {
            $page = (new PageDto())->setPage(ServerShowPage::class)->setId($server->id);
            $bt = (new ChangePageButton())->setPage($page);
            $buttonArray[$arrayIndex++] = [
                $bt->setTitle($server->domain)->render(),
                $bt->setTitle($server->panel)->render(),
                $bt->setTitle($server->status->title())->render(),
                $bt->setTitle($server->name)->render(),
            ];
        }
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $mainMenu = (new PageDto())->setPage(AdminMainMenuPage::class);
        } else {
            $mainMenu = (new PageDto())->setPage(ResellerMainMenuPage::class);
        }

        $buttonArray[++$arrayIndex] = (new PromptButton())->setPage((new PageDto())->setPage(ServerListPage::class))->setTitle(__('pages.server_list.add_new_server'))->setVariableName('add_new_server')->render();
        $buttonArray[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainMenu)->render()];

        return $this->inlineKeyboard(array_values($buttonArray));
    }
}
