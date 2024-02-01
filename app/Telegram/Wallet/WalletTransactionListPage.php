<?php

namespace App\Telegram\Wallet;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\WalletTransaction;
use App\Telegram\ClientMainMenuPage;
use Morilog\Jalali\Jalalian;

class WalletTransactionListPage extends TelegramPage
{
    public string $callBackKey = 'WTL';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        return __('pages.transaction.main');
    }

    /**
     * @return bool|string
     */
    protected function keyboard()
    {
        $userWallet = $this->user->wallets()->where('bot_id', $this->receiverBot->id)->where('currency', 'IRT')->first();
        $userWalletId = is_null($userWallet) ? 0 : $userWallet->id;
        $transactions = WalletTransaction::query()
            ->where('user_wallet_id', $userWalletId)
            ->orderBy('id', 'DESC')
            ->simplePaginate(8, ['*'], 'page', $this->pageDto->getPageNumber());
        $arrayIndex = 0;
        $buttonArray[$arrayIndex++] = [
            (new TitleButton())->setTitle(__('pages.transaction.amount'))->render(),
            (new TitleButton())->setTitle(__('pages.transaction.date'))->render(),
            (new TitleButton())->setTitle(__('pages.transaction.type'))->render(),
        ];
        /** @var WalletTransaction $transaction */
        foreach ($transactions as $index => $transaction) {
            $jalaliDate = Jalalian::fromCarbon($transaction->created_at)->format('dMY (H:m)');
            $bt = (new ChangePageButton())->setPage($this->pageDto);
            $buttonArray[$arrayIndex++] = [
                $bt->setTitle(number_format($transaction->balance))->render(),
                $bt->setTitle($jalaliDate)->render(),
                $bt->setTitle($transaction->type->title())->render(),
            ];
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
        $manageWalletPage = (new PageDto())->setPage(UserWalletPage::class);
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render(),
            (new ChangePageButton())->setTitle(__('client_pages.manage_wallet'))->setPage($manageWalletPage)->render(),
        ];
    }
}
