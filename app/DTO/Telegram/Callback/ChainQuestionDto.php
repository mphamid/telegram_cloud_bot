<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;
use Exception;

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

    /**
     * @param array $data
     * @param bool $throwException
     * @return $this
     * @throws Exception
     */
    public function fromArray(array $data, bool $throwException = false): static
    {
        $this->setPageKey($data[1]);
        $this->setId($data[2]);
        $this->setVariableName($data[3]);
        $this->setNextVariableName($data[4]);
        return $this;
    }

    /**
     * @return string
     */
    public function toData(): string
    {
        return implode('|', [$this->getPageKey(), $this->getId(), $this->getVariableName(), $this->getVariableName()]);
    }
}
