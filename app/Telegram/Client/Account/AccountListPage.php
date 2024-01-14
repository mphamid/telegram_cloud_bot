<?php

namespace App\Telegram\Client\Account;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Account;
use App\Models\Bot;
use App\Telegram\Client\ClientMainMenuPage;
use Morilog\Jalali\Jalalian;

class AccountListPage extends TelegramPage
{
    public string $callBackKey = 'CAL';

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    protected function replyMessage(): string
    {
        $message = 'لیست اکانت ها در زیر آورده شده';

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
            ->simplePaginate(8, ['*'], 'page', $this->pageDto->getPageNumber());
        $numberOfButtonInRow = 2;
        $arrayIndex = 0;
        $buttonArray[$arrayIndex++] = [
            (new TitleButton())->setTitle('عنوان')->render(),
            (new TitleButton())->setTitle('وضعیت')->render(),
            (new TitleButton())->setTitle('حجم باقی مانده')->render()
        ];
        $page = (new PageDto())->setPage(AccountShowPage::class);
        /** @var Bot $bot */
        foreach ($accounts as $index => $account) {
            $page->setId($account->id);

            $jalaliDate = Jalalian::fromCarbon($account->created_at)->format('m-d H:i');
            $title = $account->title;
            $buttonArray[$arrayIndex][] = (new ChangePageButton())
                ->setTitle($title)
                ->setPage($page)
                ->render();
            if (fmod($index + 1, $numberOfButtonInRow) == 0) {
                $arrayIndex++;
            }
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
