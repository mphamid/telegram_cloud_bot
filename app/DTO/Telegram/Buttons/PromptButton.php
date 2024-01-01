<?php

namespace App\DTO\Telegram\Buttons;

use App\DTO\Telegram\Callback\PromptQuestionDto;
use App\DTO\Telegram\PageDto;
use mphamid\ServiceRepository\BaseDto;

/**
 * @method $this setTitle(string $title)
 * @method $this setPage(PageDto $page)
 * @method $this setVariableName(string $variableName)
 * @method $this setVariableValue(string $variableName)
 * @method string getTitle()
 * @method PageDto getPage()
 * @method string getVariableName()
 * @method string getVariableValue()
 */
class PromptButton extends BaseDto
{
    protected string $title;

    protected PageDto $page;

    protected string $variableName;

    protected ?string $variableValue = null;

    private bool $forceShowValueButton = false;

    public function forceShowValue($is_force = true): static
    {
        $this->forceShowValueButton = $is_force;

        return $this;
    }

    public function render(): array
    {
        $dto = (new PromptQuestionDto())
            ->setPageKey($this->page->getPageKeyWithPageNumber())
            ->setId($this->page->getId())
            ->setVariableName($this->variableName);
        if (!is_null($this->variableValue) || $this->forceShowValueButton) {
            $text = empty($this->variableValue) ? '---' : $this->variableValue;
            $returnArray[] = ['text' => $text, 'callback_data' => $dto->toCallbackData()];
        }
        $returnArray[] = ['text' => $this->title . (!is_null($this->variableValue) ? ' :' : ''), 'callback_data' => $dto->toCallbackData()];

        return $returnArray;
    }
}
