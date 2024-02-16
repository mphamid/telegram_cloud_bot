<?php

namespace App\Telegram\Account;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ActionButton;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\PageDto;
use App\DTO\Telegram\RunActionRequestDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Account;
use App\Models\User;
use App\Services\Inbound\InboundService;
use App\Telegram\ClientMainMenuPage;
use Exception;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Validator;
use Morilog\Jalali\Jalalian;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Telegram\Bot\FileUpload\InputFile;
use Telegram\Bot\Laravel\Facades\Telegram;

class AccountShowPage extends TelegramPage
{
    public string $callBackKey = 'CAS';

    public function __construct()
    {
        $this->variableMessage = [
            't' => __('client_pages.account_show.enter_title'),
        ];
    }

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

    public function getQrCode(RunActionRequestDto $requestDto): bool
    {
        $account = Account::query()->where('id', $requestDto->getId())->first();
        $filePath = storage_path('app/account/' . $account->created_at->format('Ymd') . '/');
        if (!File::exists($filePath)) {
            File::makeDirectory($filePath, 0755, true);
        }
        $filePath .= $account->id . '.png';
        if (empty($account->link)) {
            $link = (new InboundService())->setAccount($account)->getLink();
            $account->link = $link;
            $account->save();
            unlink($filePath);
        }
        if (!File::exists($filePath)) {
            QrCode::format('png')->size(300)
                ->generate($account->link, $filePath);
            $border = 30;
            $im = imagecreatefrompng($filePath);
            $width = ImageSx($im);
            $height = ImageSy($im);
            $img_adj_width = $width + 2 * $border;
            $img_adj_height = $height + 2 * $border;
            $newImage = imagecreatetruecolor($img_adj_width, $img_adj_height);
            $border_color = imagecolorallocate($newImage, 255, 255, 255);
            imagefilledrectangle($newImage, 0, 0, $img_adj_width, $img_adj_height, $border_color);
            imageCopyResized($newImage, $im, $border, $border, 0, 0, $width, $height, $width, $height);
            ImagePNG($newImage, $filePath);
        }
        try {
            Telegram::bot($requestDto->getReceiverBot()->username)->deleteMessage([
                'chat_id' => $requestDto->getUser()->account_id,
                'message_id' => $requestDto->getReceiverBot()->pivot->menu_message_id,
            ]);
        } catch (Exception $exception) {

        }
        Telegram::bot($requestDto->getReceiverBot()->username)->sendPhoto([
            'chat_id' => $requestDto->getUser()->account_id,
            'photo' => (new InputFile($filePath)),
            'caption' => '<pre>' . $account->link . '</pre>',
            'parse_mode' => 'HTML',
            'protect_content' => false,
        ]);

        return true;
    }

    protected function replyMessage(): string
    {
        $account = Account::query()->where('id', $this->pageDto->getId())->first();
        $remainingBandwidth = $account->server->payment_cycle - $account->unpaid_bandwidth;
        $wallet = $account->user->wallets()
            ->where('currency', 'IRT')
            ->where('bot_id', $this->receiverBot->id)
            ->first();
        $remainingCredit = is_null($wallet) ? 0 : $wallet->balance;
        $availableBandwidth = ($remainingCredit / $account->server->payment_price) * config('telegram.payment_cycle');
        $message = '<b>' . __('validation.attributes.title') . "</b> : <code>" . $account->title . "</code>\n";
        $message .= '<b>' . __('client_pages.account_show.buy_date') . "</b> :\n <code>" . Jalalian::fromCarbon($account->created_at)->format('Y-m-d H:i:s') . "</code>\n";
        $message .= '<b>' . __('client_pages.account_show.used_bandwidth') . "</b> :\n <code>" . formatBytes($account->unpaid_bandwidth) . "</code>\n";
        $message .= '<b>' . __('client_pages.account_show.available_bandwidth') . "</b> :\n <code>" . formatBytes($availableBandwidth) . "</code>\n";
        $message .= '<b>' . __('client_pages.account_show.remaining_credit') . '</b> : <code>' . number_format(intval($remainingCredit)) . ' ' . __('currency.IRT') . "</code>\n";
        //        $message .= '<b>' . __('client_pages.account_show.remaining_bandwidth') . "</b> :\n <code>" . formatBytes($remainingBandwidth) . "</code>\n";
        $message .= '<b>' . __('client_pages.account_show.connected_server') . "</b> : <code>" . $account->server->show_title . "</code>\n";
        $message .= '<b>' . __('client_pages.account_show.status') . "</b> : <code>" . ($account->is_active ? __('telegram.active') : __('telegram.inactive')) . "</code>";

        return $message;
    }

    /**
     * {@inheritDoc}
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $account = Account::query()->where('id', $id)->first();
        if (is_null($account)) {
            alert(
                botUsername: $receiverBot->username,
                accountId: $user->account_id,
                message: __('pages.record_not_found')
            );
            return false;
        }
        $variables = [
            't' => 'title',
        ];
        if (array_key_exists($variableName, $variables)) {
            $this->validate($variables[$variableName], $value);
            $account->update([$variables[$variableName] => $value]);

            return true;
        }

        return false;
    }

    /**
     * @throws Exception
     */
    private function validate($fieldName, $value): void
    {
        $validateRule = [
            'title' => 'min:3',
        ];
        $validator = Validator::make([$fieldName => $value], [
            array_filter($validateRule, function ($k) use ($fieldName) {
                return $k == $fieldName;
            }, ARRAY_FILTER_USE_KEY),
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
    }

    /**
     * @return bool|string
     */
    protected function keyboard()
    {
        $account = Account::query()->where('id', $this->pageDto->getId())->first();

        $botShowPage = (new PageDto())->setPage(self::class)->setId($this->pageDto->getId());
        $accountTransactionListPage = (new PageDto())->setPage(AccountTransactionListPage::class)->setId($this->pageDto->getId());
        $promptButton = (new PromptButton())->setPage($botShowPage);
        $actionButton = (new ActionButton())->setPage($this->pageDto);

        if ($account->is_active) {
            $buttonArray[] = $promptButton->setTitle(__('pages.edit') . __('validation.attributes.title'))->setVariableName('t')->render();
            $buttonArray[] = $actionButton->setTitle(__('pages.account.get_qr_code'))->setActionName('q')->render();
        }
        if ($account->transactions()->count() > 0) {
            $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.account.transaction_list'))->setPage($accountTransactionListPage)->render()];
        }
        $buttonArray[] = [(new ChangePageButton())->setTitle(__('pages.refresh'))->setPage($this->pageDto)->render()];
        $buttonArray[] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        $mainPage = (new PageDto())->setPage(ClientMainMenuPage::class);
        $accountListPage = (new PageDto())->setPage(AccountListPage::class);

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($mainPage)->render(),
            (new ChangePageButton())->setTitle(__('client_pages.manage_my_account'))->setPage($accountListPage)->render(),
        ];
    }
}
