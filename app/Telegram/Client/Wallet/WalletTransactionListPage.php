<?php

namespace App\Telegram\Client\Wallet;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\WalletTransaction;
use App\Telegram\Client\ClientMainMenuPage;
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
        $message = 'لیست تراکنش های انجام شده';

        return $message;
    }

    /**
     * @return bool|string
     */
    protected function keyboard()
    {
        $userWallet = $this->user->wallets()->where('currency', 'IRT')->first();
        $userWalletId = is_null($userWallet) ? 0 : $userWallet->id;
        $transactions = WalletTransaction::query()
            ->where('user_wallet_id', $userWalletId)
            ->orderBy('id', 'DESC')
            ->simplePaginate(8, ['*'], 'page', $this->pageDto->getPageNumber());
        $numberOfButtonInRow = 2;
        $arrayIndex = 0;
        $buttonArray = [];
        /** @var WalletTransaction $transaction */
        foreach ($transactions as $index => $transaction) {
            $jalaliDate = Jalalian::fromCarbon($transaction->created_at)->format('dM(H)');
            $title = $transaction->type->title() . ' - ' . $jalaliDate . ' - ' . number_format($transaction->balance);
            $buttonArray[$arrayIndex][] = (new ChangePageButton())
                ->setTitle($title)
                ->setPage($this->pageDto)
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
        $manageWalletPage = (new PageDto())->setPage(UserWalletPage::class);
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        return [
            (new ChangePageButton())->setTitle(__('client_pages.manage_wallet'))->setPage($manageWalletPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render()
        ];
    }
}
