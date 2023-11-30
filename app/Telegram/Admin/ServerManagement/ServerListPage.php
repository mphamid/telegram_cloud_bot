<?php

namespace App\Telegram\Admin\ServerManagement;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\Models\Server;
use App\Models\User;
use App\Telegram\Admin\AdminMainMenuPage;
use Exception;
use Illuminate\Support\Facades\Validator;

class ServerListPage extends TelegramPage
{
    public string $callBackKey = "SL";

    public function __construct()
    {
        $this->variableMessage['add_new_server'] = __('pages.server_list.please_enter_server_title');
    }

    /**
     * @inheritDoc
     */
    public function setVariable(User $user, $connectedBot, ?string $id, string $variableName, ?string $value): bool
    {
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
            'server_title' => "string|min:3"
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }

        return (bool)Server::query()->create(['name' => $value, 'ip_address' => '', 'port' => 0, 'username' => '', 'password' => '', 'panel' => '', 'is_active' => false]);
    }

    protected function replyMessage(): string
    {
        return __('pages.server_list.main');
    }

    protected function keyboard()
    {
        $allServer = Server::query()->get();
        $numberOfBotInRow = 2;
        $arrayIndex = 0;
        $botButton = [];
        /** @var Server $server */
        foreach ($allServer as $index => $server) {
            $botButton[$arrayIndex][] = (new ChangePageButton())
                ->setTitle($server->name . " " . $server->ip_address . " " . ($server->is_active ? __('telegram.active') : __('telegram.inactive')))
                ->setPage((new PageDto())->setPage(ServerShowPage::class)->setId($server->id))
                ->render();
            if (fmod($index+1, $numberOfBotInRow) == 0) {
                $arrayIndex++;
            }
        }
        $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);

        $botButton[++$arrayIndex] = (new PromptButton())->setPage((new PageDto())->setPage(ServerListPage::class))->setTitle(__('pages.server_list.add_new_server'))->setVariableName('add_new_server')->render();;
        $botButton[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render()];


        return $this->inlineKeyboard(array_values($botButton));
    }
}
