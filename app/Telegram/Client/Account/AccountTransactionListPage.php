<?php

namespace App\Telegram\Client\Account;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Account;
use App\Models\WalletTransaction;
use App\Telegram\Client\ClientMainMenuPage;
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
        $message = 'لیست تراکنش های انجام شده اکانت';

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
        $transactions = $account->transactions()->orderBy('id', 'DESC')
            ->simplePaginate(8, ['*'], 'page', $this->pageDto->getPageNumber());
        $numberOfButtonInRow = 2;
        $arrayIndex = 0;
        $buttonArray = [];
        $page = (new PageDto())->setPage(AccountShowPage::class);
        $page->setId($account->id);

        /** @var WalletTransaction $transaction */
        foreach ($transactions as $index => $transaction) {
            $jalaliDate = Jalalian::fromCarbon($transaction->created_at)->format('m-d H:i');
            $title = $transaction->type->value . ' - ' . $jalaliDate . ' - ' . $transaction->balance;
            $buttonArray[$arrayIndex][] = (new ChangePageButton())
                ->setTitle($title)
                ->setPage($page)
                ->render();
            if (fmod($index + 1, $numberOfButtonInRow) == 0) {
                $arrayIndex++;
            }
        }
        $arrayIndex++;
        $page = (new PageDto())->setPage(self::class)->setId($this->pageDto->getId());
        $paginationKey = $this->getPaginateKey($transactions, $page);
        if (!empty($paginationKey)) {
            $buttonArray[$arrayIndex] = $paginationKey;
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
