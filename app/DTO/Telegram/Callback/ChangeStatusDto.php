<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;
use Exception;


/**
 * @method $this setVariableName(string $variableName)
 * @method $this setValue(string $value)
 * @method string getVariableName()
 * @method string getValue()
 */
class ChangeStatusDto extends PageDto
{
    protected string $variableName;
    protected ?string $value = null;

    public function __construct(array $dataArray = null, bool $throwException = false)
    {
        $this->appendReplaceArray(['variableName' => 'vn', 'value' => 'v']);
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
        $this->setValue($data[4]);
        return $this;
    }

    /**
     * @return string
     */
    public function toData(): string
    {
        return implode('|', [$this->getPageKey(), $this->getId(), $this->getVariableName(), $this->getValue()]);
    }
}
