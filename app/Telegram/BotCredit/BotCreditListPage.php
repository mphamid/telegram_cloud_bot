<?php

namespace App\Telegram\BotCredit;

use App\Base\TelegramPage;
use App\DTO\Telegram\Buttons\ChangePageButton;
use App\DTO\Telegram\Buttons\PromptButton;
use App\DTO\Telegram\Buttons\TitleButton;
use App\DTO\Telegram\PageDto;
use App\Enums\Telegram\AccessLevelEnum;
use App\Models\Bot;
use App\Models\BotCreditLog;
use App\Models\User;
use App\Telegram\AdminMainMenuPage;
use App\Telegram\BotManagement\BotShowPage;
use App\Telegram\ResellerMainMenuPage;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Morilog\Jalali\Jalalian;
use Throwable;

class BotCreditListPage extends TelegramPage
{
    public string $callBackKey = 'BCL';

    private ?string $id;

    public function __construct()
    {
        $creditCurrency = __('currency.' . strtoupper(config('telegram.bot_credit_currency')));
        $this->variableMessage['i'] = __('pages.bot_credit.prompt.increase', ['currency' => $creditCurrency]);
        $this->variableMessage['d'] = __('pages.bot_credit.prompt.decrease', ['currency' => $creditCurrency]);
    }

    public function allowAccessLevel(): array
    {
        return [AccessLevelEnum::Admin, AccessLevelEnum::Reseller];
    }

    public function process(User $user, Bot $receiverBot, PageDto $pageDto, ?string $messageId = null): void
    {
        $this->id = $pageDto->getId();
        $this->user = $user;
        $this->pageDto = $pageDto;
        $this->receiverBot = $receiverBot;
        $this->getWebhookUpdate($receiverBot->username);
        $this->reply($messageId);
    }

    /**
     * @throws Exception
     */
    public function setVariable(User $user, $receiverBot, ?string $id, string $variableName, ?string $value): bool
    {
        $validator = Validator::make(['amount' => $value], [
            'amount' => 'required|numeric|min:1|max:100000000',
        ]);
        if ($validator->fails()) {
            throw new Exception($validator->errors()->first());
        }
        $this->id = $id;

        return match ($variableName) {
            'i' => $this->increaseCredit($value),
            'd' => $this->decreaseCredit($value),
            default => false
        };
    }

    /**
     * @throws Throwable
     */
    private function increaseCredit(int $value): bool
    {
        $botUsername = $this->id;
        $bot = Bot::query()->where('username', $botUsername)->first();
        if (is_null($bot)) {
            return false;
        }
        DB::connection('mysql')->beginTransaction();
        $bot->increment('credit', $value);
        $botCredits = $bot->credits()->create([
            'credit' => $value,
            'description' => '',
        ]);
        DB::connection('mysql')->commit();

        return boolval($botCredits);
    }

    /**
     * @throws Throwable
     */
    private function decreaseCredit(int $value): bool
    {
        $botUsername = $this->id;
        $bot = Bot::query()->where('username', $botUsername)->first();
        if (is_null($bot)) {
            return false;
        }
        DB::connection('mysql')->beginTransaction();
        $bot->decrement('credit', $value);
        $botCredits = $bot->credits()->create([
            'credit' => -1 * $value,
            'description' => '',
        ]);
        DB::connection('mysql')->commit();

        return boolval($botCredits);
    }

    protected function replyMessage(): string
    {
        $selectedBot = Bot::query()->with('servers')->withCount(['users', 'credits'])->where('username', $this->id)->first();
        if (is_null($selectedBot)) {
            return __('pages.record_not_found');
        }

        return (new BotShowPage())->botDetail($selectedBot, $this->user) . "\n" .
            (($selectedBot->credits_count == 0)
                ? __('pages.bot_credit.empty_list')
                : __('pages.bot_credit.transaction_list'));
    }

    protected function keyboard()
    {
        $botUsername = $this->id;
        $bot = Bot::query()->where('username', $botUsername)->first();
        if (is_null($bot)) {
            return $this->inlineKeyboard([$this->navigationButton()]);
        }
        $botCredits = BotCreditLog::query()
            ->where('bot_id', $bot->id)
            ->orderBy('id', 'DESC')
            ->paginate(5, ['*'], 'page', $this->pageDto->getPageNumber());
        $arrayIndex = 0;
        $buttonArray[$arrayIndex++] = [
            (new TitleButton())->setTitle(__('pages.bot_credit.date'))->render(),
            (new TitleButton())->setTitle(__('pages.bot_credit.amount'))->render(),
            (new TitleButton())->setTitle(__('pages.bot_credit.type'))->render(),
        ];
        $page = (new PageDto())->setPage(BotShowCreditPage::class)->setId($this->id);
        /** @var Bot $bot */
        foreach ($botCredits as $index => $credit) {
            if ($this->user->accessLevel == AccessLevelEnum::Admin) {
                $page->setId($credit->id);
                $bt = (new ChangePageButton())->setPage($page);
            } else {
                $bt = new TitleButton();
            }

            $jalaliDate = Jalalian::fromCarbon($credit->created_at)->format('dMY (H:m)');
            $type = $credit->credit > 0 ? __('pages.bot_credit.incremental') : __('pages.bot_credit.decremental');
            $buttonArray[$arrayIndex++] = [
                $bt->setTitle($jalaliDate)->render(),
                $bt->setTitle(number_format($credit->credit))->render(),
                $bt->setTitle($type)->render(),
            ];
        }
        $arrayIndex++;
        $page = (new PageDto())->setPage(self::class)->setId($this->id);
        $paginationKey = $this->getPaginateKey($botCredits, $page);
        if (!empty($paginationKey)) {
            $buttonArray[$arrayIndex] = $paginationKey;
        }
        $thisPage = (new PageDto())->setPage(self::class)->setId($this->id);
        $promptButton = (new PromptButton())->setPage($thisPage);

        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $buttonArray[++$arrayIndex] = array_merge(
                $promptButton->setTitle(__('pages.bot_credit.increase'))->setVariableName('i')->render(),
                $promptButton->setTitle(__('pages.bot_credit.decrease'))->setVariableName('d')->render()
            );
        }

        if ($this->user->accessLevel == AccessLevelEnum::Reseller) {
            $buttonArray[++$arrayIndex] =
                [(new ChangePageButton())->setPage((new PageDto())
                    ->setPage(BotChargeCreditPage::class))
                    ->setTitle(__('pages.bot_credit.increase'))
                    ->render()];
        }
        $buttonArray[++$arrayIndex] = $this->navigationButton();

        return $this->inlineKeyboard(array_values($buttonArray));
    }

    private function navigationButton(): array
    {
        if ($this->user->accessLevel == AccessLevelEnum::Admin) {
            $adminMainPage = (new PageDto())->setPage(AdminMainMenuPage::class);
            $editBotPage = (new PageDto())->setPage(BotShowPage::class)->setId($this->id);

            return [
                (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($adminMainPage)->render(),
                (new ChangePageButton())->setTitle(__('pages.bot_show.back_to_bot_edit'))->setPage($editBotPage)->render(),
            ];
        }
        $resellerMainPage = (new PageDto())->setPage(ResellerMainMenuPage::class);

        return [
            (new ChangePageButton())->setTitle(__('pages.back_to_main_menu'))->setPage($resellerMainPage)->render(),
        ];
    }
}
