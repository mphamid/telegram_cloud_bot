<?php

namespace App\Telegram\Admin\BotManagement;

use App\Base\TelegramPage;
use App\Base\TelegramPageManager;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use App\Models\Bot;
use App\Models\Server;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\Validator;
use Telegram\Bot\Exceptions\TelegramSDKException;

class BotDisconnectServerPage extends TelegramPage
{
    public string $callBackKey = "BDS";
    private ?string $id;

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            's' => 'selectServer'
        };
    }

    /**
     * @param User $user
     * @param $connectedBot
     * @param string|null $id
     * @param $callbackQueryId
     * @param $value
     * @return bool
     * @throws TelegramSDKException
     */
    public function selectServer(User $user, $connectedBot, ?string $id, $callbackQueryId, $value = null): bool
    {
        $selectedServer = Server::query()->where('id', $value)->first();
        if (is_null($selectedServer)) {
            return false;
        }
        $selectedBot = Bot::query()->where('username', $id)->first();
        if (is_null($selectedBot)) {
            return false;
        }
        $selectedBot->servers()->detach($selectedServer);
        TelegramPageManager::getPageClass((new BotConnectionPage())->callBackKey)
            ->process(
                user: $user,
                connectedBot: $connectedBot,
                pageDto: (new ChangePageDto())->setPage(BotConnectionPage::class)->setId($id),
                messageId: $connectedBot->pivot->menu_message_id);
        return false;
    }

    public function process(User $user, $connectedBot, PageDto $pageDto, string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->pageDto = $pageDto;
        $this->connectedBot = $connectedBot;
        $this->getWebhookUpdate($connectedBot->username);
        $this->reply($messageId);
    }

    protected function replyMessage(): string
    {
        $selectedBot = Bot::query()->with('servers')->withCount('users')->where('username', $this->id)->first();
        return (new BotShowPage())->botDetail($selectedBot) . "\n" . __('pages.bot_disconnect_server.main');
    }

    protected function keyboard()
    {
        $botUsername = $this->id;
        $allActiveServer = Server::query()
            ->whereHas('bots', function ($query) use ($botUsername) {
                return $query->where('username', $botUsername);
            })
            ->get();
        $numberOfButtonInRow = 2;
        $arrayIndex = 1;
        $buttonArray = [];
        $page = (new PageDto())->setPage(BotDisconnectServerPage::class)->setId($this->id);
        /** @var Bot $bot */
        foreach ($allActiveServer as $index => $server) {
            $title = $server->name . ' ' . $server->ip_address;
            $buttonArray[$arrayIndex][] = (new ActionButton())
                ->setTitle($title)
                ->setPage($page)
                ->setActionName('s')
                ->setValue($server->id)
                ->render()[0];
            if (fmod($index, $numberOfButtonInRow) == 0) {
                $arrayIndex++;
            }
        }
        $page = (new PageDto())->setPage(BotConnectionPage::class)->setId($this->id);

        $buttonArray[++$arrayIndex] = [(new ChangePageButton())->setTitle(__('telegram.cancel_button'))->setPage($page)->render()];

        return $this->inlineKeyboard(array_values($buttonArray));
    }
}
