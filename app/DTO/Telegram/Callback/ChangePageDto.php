<?php

namespace App\DTO\Telegram\Callback;

use App\DTO\Telegram\PageDto;
use Exception;


class ChangePageDto extends PageDto
{

    /**
     * @param array $data
     * @param bool $throwException
     * @return $this
     * @throws Exception
     */
    public function fromArray(array $data, bool $throwException = false): static
    {
        $pageKey = preg_replace('/[0-9]+/', '', $data[1]);
        $pageNumber = filter_var($data[1], FILTER_SANITIZE_NUMBER_INT);
        $this->setPageKey($pageKey);
        if (!empty($pageNumber)) {
            $this->setPageNumber((int)$pageNumber);
        }
        $this->setId($data[2]);
        return $this;
    }

    public function toData(): string
    {
        return implode('|', [$this->getPageKey(), $this->getId()]);
    }
}
