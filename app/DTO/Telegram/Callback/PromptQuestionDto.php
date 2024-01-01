<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;
use Exception;

/**
 * @method $this setVariableName(string $variableName)
 * @method string getVariableName()
 */
class PromptQuestionDto extends PageDto
{
    protected string $variableName;

    public function __construct(?array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['variableName' => 'vn']);
        parent::__construct($dataArray, $throwException);
    }

    /**
     * @return $this
     *
     * @throws Exception
     */
    public function fromArray(array $data, bool $throwException = false): static
    {
        $this->setPageKey($data[1]);
        $this->setId($data[2]);
        $this->setVariableName($data[3]);

        return $this;
    }

    public function toData(): string
    {
        return implode('|', [$this->getPageKey(), $this->getId(), $this->getVariableName()]);
    }
}
