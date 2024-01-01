<?php

namespace App\DTO\Telegram;

use App\Base\TelegramPageManager;
use Illuminate\Support\Facades\Log;
use mphamid\ServiceRepository\BaseDto;
use ReflectionClass;

/**
 * @method $this setId(string $id)
 * @method $this setPageNumber(int $id)
 * @method string getPageKey()
 * @method string getId()
 * @method int getPageNumber()
 */
class PageDto extends BaseDto
{
    protected string $pageKey;
    protected ?string $id = null;
    protected ?int $pageNumber = null;
    private array $replaceArray = ['pageKey' => 'pk'];

    public function toCallbackData(): string
    {
        $callbackType = preg_replace('/(?![A-Z])./', '', str_replace('Dto', '', (new ReflectionClass(get_called_class()))->getShortName()));
        $callbackString = strtolower($callbackType) . '|' . $this->toData();
        if (strlen($callbackString) > 64) {
            Log::critical('Invalid Callback data : ' . $callbackString);
            $callbackString = 'disable';
        }

        return $callbackString;
    }

    public function toData(): string
    {
        return implode('|', $this->toArray());
    }

    public function toArray(): array
    {
        $pageArray = parent::toArray();
        $pageArray['pageKey'] = $pageArray['pageKey'] . (!is_null($pageArray['pageNumber']) ? $pageArray['pageNumber'] : '');
        unset($pageArray['pageNumber']);

        return array_filter($this->array_replace_keys($pageArray, $this->replaceArray));
    }

    /**
     * @param bool $override
     */
    private function array_replace_keys(array $array, array $replacements, $override = false): array
    {
        foreach ($replacements as $old => $new) {
            if (is_int($new) || is_string($new)) {
                if (array_key_exists($old, $array)) {
                    if (array_key_exists($new, $array) && $override === false) {
                        continue;
                    }
                    $array[$new] = $array[$old];
                    unset($array[$old]);
                }
            }
        }

        return $array;
    }

    public function toJson(): string
    {
        return json_encode($this->toArray());
    }

    /**
     * @return $this
     */
    public function setPage(string $classNameSpace): static
    {
        $callBackKey = array_search($classNameSpace, TelegramPageManager::$pages);
        if (empty($callBackKey)) {
            Log::critical('class (' . $classNameSpace . ') not register in page manager ,please register in AppServiceProvider');
            $callBackKey = 'MainMenu';
        }
        $this->pageKey = $callBackKey;

        return $this;
    }

    /**
     * @return $this
     */
    public function setPageKey(string $callBackKey): static
    {
        $this->pageKey = $callBackKey;

        return $this;
    }

    public function getPageKeyWithPageNumber(): string
    {
        return $this->pageKey . (!is_null($this->pageNumber) ? $this->pageNumber : '');
    }

    protected function appendReplaceArray(array $newReplaceArray): void
    {
        $this->replaceArray = array_merge($this->replaceArray, $newReplaceArray);
    }
}
