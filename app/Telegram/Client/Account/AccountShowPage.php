<?php

namespace App\Telegram\Client\Account;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Account;
use App\Telegram\Client\ClientMainMenuPage;
use Exception;
use Illuminate\Support\Facades\File;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Telegram\Bot\FileUpload\InputFile;
use Telegram\Bot\Laravel\Facades\Telegram;

class AccountShowPage extends TelegramPage
{
    public string $callBackKey = 'CAS';

    /**
     * @return array
     */
    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Client, AccessLevelEnum::Reseller];
    }

    public function getActionMethodName(string $getActionName): string
    {
        return match ($getActionName) {
            'q' => 'getQrCode'
        };
    }

    public function getQrCode(RunActionRequestDto $requestDto)
    {
        $account = Account::query()->where('id', $requestDto->getId())->first();
        $filePath = storage_path('app/account/' . $account->created_at->format('Ymd') . '/' );
        if (!File::exists($filePath)) {
            File::makeDirectory($filePath, 0755, true);
        }
        $filePath .= $account->id . '.png';
        if(!File::exists($filePath)){
            QrCode::format('png')->size(300)
                ->generate($account->link, $filePath);
        }
        try{
            Telegram::bot($requestDto->getReceiverBot()->username)->deleteMessage([
                'chat_id' => $requestDto->getUser()->account_id,
                'message_id' => $requestDto->getReceiverBot()->pivot->menu_message_id
            ]);
        }catch (Exception $exception){

        }
        Telegram::bot($requestDto->getReceiverBot()->username)->sendPhoto([
            'chat_id' => $requestDto->getUser()->account_id,
            'photo' => (new InputFile($filePath)),
            'caption' => $account->link,
            'protect_content' => true,
        ]);
        return true;
    }

    /**
     * @return string
     */
    protected function replyMessage(): string
    {
        $message = 'توضیحات اکانت';
        return $message;
    }

    /**
     * @return bool|string
     */
    protected function keyboard()
    {
        $actionButton = (new ActionButton())->setPage($this->pageDto);

        $buttonArray[] = $actionButton->setTitle(__('pages.account.get_qr_code'))->setActionName('q')->render();


        $buttonArray[] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $accountListPage = (new PageDto())->setPage(AccountListPage::class);

        return [
            (new ChangePageButton())->setTitle(__('client_pages.manage_my_account'))->setPage($accountListPage)->render(),
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render(),
        ];
    }
}
