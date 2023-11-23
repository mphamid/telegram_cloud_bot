<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;

/**
 * @method $this setVariableName(string $variableName)
 * @method $this setNextVariableName(string $nextVariableName)
 * @method string getVariableName()
 * @method string getNextVariableName()
 */
class ChainQuestionDto extends PageDto
{
    protected string $variableName;
    protected string $nextVariableName;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['variableName' => 'vn', 'nextVariableName' => 'nvn']);
        parent::__construct($dataArray, $throwException);
    }
}
