<?php

namespace App\DTO\Telegram\Buttons;

use App\DTO\Telegram\Callback\ChangePageDto;
use App\DTO\Telegram\PageDto;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setTitle(string $title)
 * @method $this setPage(PageDto $page)
 * @method string getTitle()
 * @method PageDto getPage()
 */
class ChangePageButton extends BaseDto
{
    protected ?string $title;

    protected PageDto $page;

    public function render(): array
    {
        $dto = (new ChangePageDto())
            ->setPageKey($this->page->getPageKeyWithPageNumber())
            ->setId($this->page->getId());
        $text = empty($this->title) ? '--' : $this->title;
        return ['text' => $text, 'callback_data' => $dto->toCallbackData()];
    }
}
