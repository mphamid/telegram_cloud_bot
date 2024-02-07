<?php

namespace App\Telegram\Account;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Account;
use App\Models\Bot;
use App\Services\Wallet\WalletRepository;
use App\Telegram\ClientMainMenuPage;

class AccountListPage extends TelegramPage
{
    public string $callBackKey = 'CAL';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        $walletService = resolve(WalletRepository::class);
        $userWallet = $walletService->getUserWallet($this->receiverBot, $this->user);
        $accountServers = Account::query()->select(['server_id'])
            ->where('user_id', $this->user->id)
            ->where('bot_id', $this->receiverBot->id)
            ->with('server')
            ->groupBy('server_id')
            ->get();
        $message = __('client_pages.account_show.remaining_bandwidth_estimate') . "\n";
        foreach ($accountServers as $accountServer) {
            $message .= $accountServer->server->show_title . ' = <code>'. formatBytes((($userWallet->balance / $accountServer->server->payment_price)) * config('telegram.payment_cycle'))."</code>\n";
        }
        $message .= __('client_pages.account_show.main');
        return $message;
    }

    /**
     * @return bool|string
     */
    protected function keyboard()
    {
        $accounts = Account::query()
            ->with('server')
            ->where('bot_id', $this->receiverBot->id)
            ->where('user_id', $this->user->id)
            ->orderBy('id', 'DESC')
            ->paginate(5, ['*'], 'page', $this->pageDto->getPageNumber());
        $arrayIndex = 0;
        $buttonArray[$arrayIndex++] = [
//            (new TitleButton())->setTitle('حجم باقی مانده')->render(),
            (new TitleButton())->setTitle('سرور')->render(),
            (new TitleButton())->setTitle('وضعیت')->render(),
            (new TitleButton())->setTitle('عنوان')->render(),
        ];
        $page = (new PageDto())->setPage(AccountShowPage::class);
        /** @var Bot $bot */
        foreach ($accounts as $index => $account) {
            $page->setId($account->id);
            $rowNumber = ($index + 1) + ($accounts->perPage() * ($accounts->currentPage() - 1));
            $title = $rowNumber . ' . ' . $account->title;
            $bt = (new ChangePageButton())->setPage($page);
            $buttonArray[$arrayIndex++] = [
//                $bt->setTitle(formatBytes($account->server->payment_cycle - $account->unpaid_bandwidth))->render(),
                $bt->setTitle($account->server->show_title)->render(),
                $bt->setTitle($account->is_active ? "✅" : "❌")->render(),
                $bt->setTitle($title)->render(),
            ];
        }
        $arrayIndex++;
        $page = (new PageDto())->setPage(self::class);
        $paginationKey = $this->getPaginateKey($accounts, $page);
        if (!empty($paginationKey)) {
            $buttonArray[$arrayIndex] = $paginationKey;
        }
        $buttonArray[++$arrayIndex] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render(),
        ];
    }
}
