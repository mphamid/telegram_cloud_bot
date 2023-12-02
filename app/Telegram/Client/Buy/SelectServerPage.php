<?php

namespace App\Telegram\Client\Buy;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Server;
use App\Telegram\Admin\ServerManagement\ServerShowPage;
use App\Telegram\Client\ClientMainMenuPage;

class SelectServerPage extends TelegramPage
{
    public string $callBackKey = 'SS';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client,AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        $serverCount = $this->receiverBot->servers()->where('is_active', true)->count();
        return $serverCount == 0
            ? __('client_pages.select_server.no_server')
            : __('client_pages.select_server.please_select_server', ['num' => $serverCount]);
    }

    protected function keyboard()
    {
        $allServer = $this->receiverBot->servers()->where('is_active', true)->get();
        $numberOfBotInRow = 2;
        $arrayIndex = 0;
        $botButton = [];
        /** @var Server $server */
        foreach ($allServer as $index => $server) {
            $botButton[$arrayIndex][] = (new ChangePageButton())
                ->setTitle($server->name)
                ->setPage((new PageDto())->setPage(ServerShowPage::class)->setId($server->id))
                ->render();
            if (fmod($index + 1, $numberOfBotInRow) == 0) {
                $arrayIndex++;
            }
        }
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);

        $botButton[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()];


        return $this->inlineKeyboard(array_values($botButton));
    }

}
