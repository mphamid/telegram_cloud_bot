<?php

namespace App\DTO\Telegram\Buttons;


use App\DTO\Telegram\Callback\RunActionDto;
use App\DTO\Telegram\PageDto;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setTitle(string $title)
 * @method $this setPage(PageDto $page)
 * @method $this setActionName(string $actionName)
 * @method string getTitle()
 * @method PageDto getPage()
 * @method string getActionName()
 */
class ActionButton extends BaseDto
{
    protected string $title;
    protected PageDto $page;
    protected string $actionName;

    public function render(): array
    {
        $dto = (new RunActionDto())
            ->setPageKey($this->page->getPageKey())
            ->setId($this->page->getId())
            ->setActionName($this->actionName);
        $returnArray[] = ['text' => $this->title, "callback_data" => $dto->toCallbackData()];
        return $returnArray;
    }
}
