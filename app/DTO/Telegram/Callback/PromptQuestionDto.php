<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;

/**
 * @method $this setVariableName(string $variableName)
 * @method string getVariableName()
 */
class PromptQuestionDto extends PageDto
{
    protected string $variableName;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['variableName' => 'vn']);
        parent::__construct($dataArray, $throwException);
    }
}
