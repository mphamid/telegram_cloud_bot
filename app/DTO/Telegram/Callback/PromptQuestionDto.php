<?php

namespace App\DTO\Telegram\Callback;

use App\Base\CallbackBaseDto;

/**
 * @method $this setVariableName(string $variableName)
 * @method string getVariableName()
 */
class PromptQuestionDto extends CallbackBaseDto
{
    protected string $variableName;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['variableName' => 'vn']);
        parent::__construct($dataArray, $throwException);
    }
}
