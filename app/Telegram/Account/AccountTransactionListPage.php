<?php

namespace App\Telegram\Account;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Account;
use App\Models\WalletTransaction;
use App\Telegram\ClientMainMenuPage;
use Morilog\Jalali\Jalalian;

class AccountTransactionListPage extends TelegramPage
{
    public string $callBackKey = 'ATL';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        $message = '5 تراکنش آخر اکانت در زیر آورده شده';

        return $message;
    }

    /**
     * @return bool|string
     */
    protected function keyboard()
    {
        $account = Account::query()
            ->with('server')
            ->where('bot_id', $this->receiverBot->id)
            ->where('user_id', $this->user->id)
            ->where('id', $this->pageDto->getId())
            ->first();
        $transactions = $account->transactions()->orderBy('id', 'DESC')->limit(5)->get();
        $arrayIndex = 0;
        $buttonArray = [];
        $page = (new PageDto())->setPage(AccountShowPage::class);
        $page->setId($account->id);
        $buttonArray[$arrayIndex++] = [
            (new TitleButton())->setTitle(__('pages.transaction.amount'))->render(),
            (new TitleButton())->setTitle(__('pages.transaction.date'))->render(),
            (new TitleButton())->setTitle(__('pages.transaction.type'))->render(),
        ];
        /** @var WalletTransaction $transaction */
        foreach ($transactions as $transaction) {
            $jalaliDate = Jalalian::fromCarbon($transaction->created_at)->format('m-d H:i');
            $bt = (new ChangePageButton())->setPage($this->pageDto);
            $buttonArray[$arrayIndex++] = [
                $bt->setTitle(number_format($transaction->balance))->render(),
                $bt->setTitle($jalaliDate)->render(),
                $bt->setTitle($transaction->type->title())->render(),
            ];
        }
        $buttonArray[++$arrayIndex] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $accountPage = (new PageDto())->setPage(AccountShowPage::class)->setId($this->pageDto->getId());

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.account.back_to_account'))->setPage($accountPage)->render(),
        ];
    }
}
